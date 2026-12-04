<?php

declare(strict_types=1);

namespace OCA\Gestion\Service;

final class QuebecTaxes {
    // Rates in thousandths of one percent. Amounts in integer Canadian cents.
    private const RATES = ['GST' => 5000, 'QST' => 9975];

    public static function forLine(array $row): array {
        $treatment = $row['quebec_tax'];
        if ($treatment === 'inherit') $treatment = $row['product_tax'];
        if ($treatment === 'inherit') $treatment = $row['document_tax'];
        BillingMode::checkQuebecTax($treatment, false);
        $net = (int)round(CommercialMath::lineTotal((object)$row) * 100);
        $taxes = [];
        foreach (self::RATES as $name => $rate) {
            if ($treatment === 'both' || $treatment === strtolower($name)) {
                $taxes[] = ['name' => $name, 'rate' => $rate, 'cents' => (int)round($net * $rate / 100000)];
            }
        }
        return ['treatment' => $treatment, 'net' => $net, 'taxes' => $taxes];
    }
}
