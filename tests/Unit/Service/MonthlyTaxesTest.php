<?php

declare(strict_types=1);

namespace OCA\Gestion\Tests\Unit\Service;

use OCA\Gestion\Service\MonthlyTaxes;
use PHPUnit\Framework\TestCase;

class MonthlyTaxesTest extends TestCase {
    public function testRoundingByRateAndInvoiceBeforeMonthlyAggregation(): void {
        $line = static fn ($price, $rate) => (object)[
            'prix_unitaire' => $price, 'quantite' => 1, 'vat' => $rate, 'custom_taxes' => [],
        ];
        $invoice = [
            'date' => '2026-03-10', 'mode' => 'france', 'devise' => 'EUR',
            'lines' => [$line(0.02, 20), $line(0.02, 20), $line(10, 5.5), $line(100, 0)],
        ];
        // Each invoice rounds 0.008 to 0.01. Three invoices give 0.03, not 0.02.
        $groups = MonthlyTaxes::summarize([$invoice, $invoice, $invoice, ['devise' => 'USD'] + $invoice]);
        $currencies = array_column($groups, null, 'currency');
        self::assertSame(168, $currencies['EUR']['totalCents']);
        self::assertSame([3, 165, 0], array_column($currencies['EUR']['taxes'], 'cents'));
        self::assertSame(56, $currencies['USD']['totalCents']);
    }

    public function testExemptQuebecInvoiceHasZeroCollectedTax(): void {
        $groups = MonthlyTaxes::summarize([[
            'date' => '2026-02-01', 'mode' => 'canada', 'devise' => 'CAD',
            'lines' => [(object)['tax_detail' => ['treatment' => 'exempt', 'taxes' => []], 'custom_taxes' => []]],
        ]]);
        self::assertSame([], $groups[0]['taxes']);
        self::assertSame(0, $groups[0]['totalCents']);
    }
}
