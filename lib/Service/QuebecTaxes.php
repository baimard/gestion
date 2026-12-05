<?php

declare(strict_types=1);

namespace OCA\Gestion\Service;

final class QuebecTaxes {
    // Rates in thousandths of one percent. Amounts in integer Canadian cents.
    private const RATES = ['GST' => 5000, 'QST' => 9975];

    public static function registrationLines(object $company, \OCP\IL10N $l): array {
        $lines = [];
        foreach ([
            ['legal_one', $l->t('GST'), $l->t('Company legal information line one')],
            ['legal_two', $l->t('QST'), $l->t('Company legal information line two')],
        ] as [$field, $label, $oldDefault]) {
            $value = trim(html_entity_decode((string)($company->$field ?? ''), ENT_QUOTES, 'UTF-8'));
            if ($value === '' || $value === $oldDefault) continue;
            // Older companies could use these fields for free-form legal notices.
            $isUnlabelledNumber = preg_match('/\d/u', $value) && !preg_match('/\b(?:GST|QST|TPS|TVQ)\b/iu', $value);
            $lines[] = $isUnlabelledNumber ? '№ ' . $label . ' : ' . $value : $value;
        }
        return $lines;
    }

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
