<?php

declare(strict_types=1);

namespace OCA\Gestion\Service;

use OCA\Gestion\Db\Bdd;

final class BankMatchSuggestions {
    public function __construct(private Bdd $db, private DataService $data, private FacturXService $facturX) {}

    public function forCredit(int $company, array $movement): array {
        $amount = $movement['amount_cents'] ?? null;
        $currency = $movement['currency'] ?? '';
        if (($movement['status'] ?? '') !== 'completed' || ($movement['side'] ?? '') !== 'credit'
            || !is_int($amount) || $amount <= 0 || !preg_match('/^[A-Z]{3}$/D', $currency)) {
            return [];
        }
        $date = substr($movement['settled_at'] ?? '', 0, 10);
        $settled = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$settled || $settled->format('Y-m-d') !== $date) return [];

        $candidates = $this->db->bankMatchCandidates($company, $settled->modify('-120 days')->format('Y-m-d'), $date);
        if (!$candidates) return [];
        $current = json_decode($this->data->getConfiguration(), true, 512, JSON_THROW_ON_ERROR)[0];
        $reference = ($movement['reference'] ?? '') . ' ' . ($movement['label'] ?? '');
        $matches = [];
        foreach ($candidates as $row) {
            $snapshot = json_decode($row['issuer_snapshot'] ?? '{}', true, 512, JSON_THROW_ON_ERROR);
            if (FacturXService::currency((object)array_replace($current, $snapshot)) !== $currency) continue;
            $products = json_decode($this->db->getListProduit($row['id_devis'], $company), false, 512, JSON_THROW_ON_ERROR);
            $total = $this->facturX->calculateTotals($products)['totalTTC'];
            if ((int)round($total * 100) !== $amount) continue;
            $number = StoredText::decode((string)$row['num']);
            $matches[] = [
                'id' => (int)$row['id'],
                'number' => $number,
                'customer' => StoredText::decode((string)($row['entreprise'] ?: trim($row['prenom'] . ' ' . $row['nom']))),
                'reference' => $number !== '' && preg_match('~(?<![\p{L}\p{N}])' . preg_quote($number, '~') . '(?![\p{L}\p{N}])~iu', $reference) === 1,
            ];
        }
        usort($matches, static fn(array $a, array $b) => $b['reference'] <=> $a['reference']);
        return array_slice($matches, 0, 5);
    }
}
