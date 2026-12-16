<?php

declare(strict_types=1);

namespace OCA\Gestion\Service;

final class MonthlyTaxes {
    public static function summarize(iterable $invoices): array {
        $facturX = new FacturXService();
        $groups = [];
        foreach ($invoices as $invoice) {
            $date = trim((string)$invoice['date']);
            if ($date === '') throw new \UnexpectedValueException('Missing invoice date.');
            $month = (new \DateTimeImmutable($date))->format('Y-m');
            $mode = $invoice['mode'] === 'legacy' ? 'france' : $invoice['mode'];
            $currency = FacturXService::currency((object)['devise' => $invoice['devise']]);
            $key = "$month:$mode:$currency";
            $groups[$key] ??= compact('month', 'mode', 'currency') + ['taxes' => []];
            $taxes = &$groups[$key]['taxes'];

            // VAT is rounded once per category and rate on each invoice.
            if ($mode !== 'canada') {
                foreach ($facturX->calculateTotals($invoice['lines'])['vatLines'] as $vat) {
                    self::add($taxes, $mode === 'global' ? 'manual' : 'VAT', null, $vat['rate'],
                        (int)round($vat['base'] * 100), (int)round($vat['amount'] * 100));
                }
            }

            // Québec and company taxes are already rounded in cents on each line.
            foreach ($invoice['lines'] as $line) {
                if ($mode === 'canada') {
                    $detail = $line->tax_detail;
                    foreach ($detail['taxes'] as $tax) {
                        self::add($taxes, $tax['name'], null, $tax['rate'] / 1000, $detail['net'], $tax['cents']);
                    }
                }
                foreach ($line->custom_taxes as $tax) {
                    self::add($taxes, 'custom', $tax['name'], (float)$tax['rate'],
                        (int)round(CommercialMath::lineTotal($line) * 100), $tax['cents']);
                }
            }
            unset($taxes);
        }

        krsort($groups);
        foreach ($groups as &$group) {
            $group['taxes'] = array_values($group['taxes']);
            $group['totalCents'] = array_sum(array_column($group['taxes'], 'cents'));
        }
        return array_values($groups);
    }

    private static function add(array &$taxes, string $kind, ?string $name, float $rate, int $baseCents, int $cents): void {
        $key = "$kind:$rate:$name";
        $taxes[$key] ??= compact('kind', 'name', 'rate') + ['baseCents' => 0, 'cents' => 0];
        $taxes[$key]['baseCents'] += $baseCents;
        $taxes[$key]['cents'] += $cents;
    }
}
