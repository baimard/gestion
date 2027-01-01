<?php

declare(strict_types=1);

namespace OCA\Gestion\Service;

use OCA\Gestion\Db\Bdd;

/** Read-only reconciliation. The two sides can represent the same sale or purchase, so never add them. */
final class InvoiceComparison {
    public function __construct(private QontoApi $api, private Bdd $db) {}

    public function forMonth(array $config, int $company, string $month): array {
        if (!preg_match('/^[1-9]\d{3}-(0[1-9]|1[0-2])$/D', $month)) throw new \InvalidArgumentException('Invalid month.');
        $local = $this->db->finalizedFranceInvoicesForComparison($company, $config['login'], $month);
        $purchases = $sales = $other = [];
        $undated = $incomplete = 0;
        foreach ([true, false] as $received) {
            foreach ($this->api->monthlyInvoices($config, $month, $received) as $item) {
                if ($received && $item['excluded']) continue;
                if ($item['date'] === null) {
                    $undated++;
                    continue;
                }
                if ($item['amountCents'] === null || $item['currency'] === '' || ($received && !$item['knownSource'])) {
                    $incomplete++;
                    continue;
                }
                if (!$received) {
                    $sales[] = $item;
                } elseif ($item['network']) {
                    $purchases[] = $item;
                } else {
                    $other[] = $item;
                }
            }
        }
        $groups = [];
        $this->compare($groups, 'received', $purchases, $other);
        $this->compare($groups, 'issued', $sales, $local);
        return ['groups' => array_values($groups), 'undated' => $undated, 'incomplete' => $incomplete];
    }

    private static function key(array $row, bool $purchase): ?string {
        $number = trim($row['number']);
        if ($number === '') return null;
        if (!$purchase) return $number;
        $supplier = $row['supplierId'] ?: mb_strtolower(trim($row['supplier']));
        if ($supplier === '') return null;
        return json_encode([$supplier, $number, $row['creditNote']], JSON_THROW_ON_ERROR);
    }

    /** Prefer the tracked Qonto ID. Otherwise only pair a unique number on both sides. */
    private function compare(array &$groups, string $flow, array $remote, array $reference): void {
        $purchase = $flow === 'received';
        $ids = $remoteKeys = $referenceKeys = $reserved = [];
        foreach ($remote as $index => $row) {
            $ids[$row['id']] = $index;
            $key = self::key($row, $purchase);
            if ($key !== null) $remoteKeys[$key][] = $index;
        }
        foreach ($reference as $row) {
            $key = self::key($row, $purchase);
            if ($key !== null) $referenceKeys[$key][] = $row['id'];
            if (isset($row['remoteId'])) $reserved[$row['remoteId']] = true;
        }

        foreach ($reference as $row) {
            $key = self::key($row, $purchase);
            $matches = $key === null ? [] : ($remoteKeys[$key] ?? []);
            $ambiguous = count($matches) > 1 || count($referenceKeys[$key] ?? []) > 1;
            $index = $ids[$row['remoteId'] ?? ''] ?? null;
            if (!isset($row['remoteId']) && !$ambiguous && $matches) {
                $candidate = $remote[$matches[0]] ?? null;
                if ($candidate && !isset($reserved[$candidate['id']])) $index = $matches[0];
            }
            $item = $remote[$index] ?? null;
            if ($item !== null) unset($remote[$index]);
            $this->record($groups, $flow, $item, $row, $ambiguous);
        }
        foreach ($remote as $row) {
            $key = self::key($row, $purchase);
            $this->record($groups, $flow, $row, null, count($remoteKeys[$key] ?? []) > 1);
        }
    }

    private function record(array &$groups, string $flow, ?array $item, ?array $reference, bool $ambiguous): void {
        $purchase = $flow === 'received';
        $reason = null;
        if (!$purchase && $item !== null && ($item['status'] === 'canceled' || $item['delivery'] !== 'Transmitted')) {
            if ($reference === null) return;
            $reason = $item['status'] === 'canceled' ? 'canceled' : ($item['delivery'] ?: 'unconfirmed');
            $item = null;
        }
        if ($item && $reference && $item['currency'] !== $reference['currency']) {
            // Each side contributes to its own currency. No implicit exchange rate.
            $this->add($groups, $flow, $item, null, 'currency');
            $this->add($groups, $flow, null, $reference, 'currency');
            return;
        }
        if ($ambiguous || !empty($item['duplicate']) || !empty($reference['duplicate'])) {
            $reason = 'duplicate';
        } elseif ($item === null) {
            $reason ??= 'referenceOnly';
        } elseif ($reference === null) {
            $reason = 'networkOnly';
        } elseif ($item['number'] !== $reference['number']) {
            $reason = 'number';
        } elseif ($item['amountCents'] !== $reference['amountCents']) {
            $reason = 'amount';
        } elseif ($item['date'] !== $reference['date']) {
            $reason = 'date';
        } elseif (!$purchase && !isset($reference['remoteId'])
            && mb_strtolower(trim($item['customer'])) !== mb_strtolower(trim($reference['customer']))) {
            $reason = 'customer';
        }
        $this->add($groups, $flow, $item, $reference, $reason ?? 'match');
    }

    private function add(array &$groups, string $flow, ?array $item, ?array $reference, string $reason): void {
        $currency = $item['currency'] ?? $reference['currency'];
        $key = "$flow:$currency";
        $groups[$key] ??= compact('flow', 'currency') + [
            'networkCents' => 0, 'referenceCents' => 0, 'differenceCents' => 0, 'rows' => [],
        ];
        $group = &$groups[$key];
        $network = $item['amountCents'] ?? null;
        $base = $reference['amountCents'] ?? null;
        $group['networkCents'] += $network ?? 0;
        $group['referenceCents'] += $base ?? 0;
        $group['differenceCents'] = $group['networkCents'] - $group['referenceCents'];
        $party = $flow === 'received' ? 'supplier' : 'customer';
        $group['rows'][] = [
            'invoice' => $flow === 'issued' ? ($reference['id'] ?? null) : null,
            'number' => $reference['number'] ?? $item['number'],
            'party' => $reference[$party] ?? $item[$party],
            'networkNumber' => $item['number'] ?? null,
            'networkParty' => $item[$party] ?? null,
            'networkDate' => $item['date'] ?? null,
            'referenceDate' => $reference['date'] ?? null,
            'networkCents' => $network,
            'referenceCents' => $base,
            'differenceCents' => ($network ?? 0) - ($base ?? 0),
            'reason' => $reason,
        ];
    }
}
