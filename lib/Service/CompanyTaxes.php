<?php

declare(strict_types=1);

namespace OCA\Gestion\Service;

final class CompanyTaxes {
    public static function supported(string $mode): bool {
        return in_array($mode, ['canada', 'global'], true);
    }

    /** Keep decimal percentages as strings in storage, including in backups. */
    public static function definition(string $name, string $rate): array {
        $name = trim($name);
        $rate = trim($rate);
        if ($name === '' || mb_strlen($name) > 100 || preg_match('/[[:cntrl:]]/u', $name)) {
            throw new \InvalidArgumentException('Enter a tax name of up to 100 characters.');
        }
        if (!preg_match('/^\d{1,4}(?:\.\d{1,6})?$/D', $rate)) {
            throw new \InvalidArgumentException('Enter a non-negative percentage with up to six decimal places.');
        }
        [$whole, $fraction] = array_pad(explode('.', $rate, 2), 2, '');
        $fraction = rtrim($fraction, '0');
        return ['name' => $name, 'rate' => (int)$whole . ($fraction !== '' ? '.' . $fraction : '')];
    }

    public static function catalog(?string $json): array {
        $entries = json_decode($json ?? '{}', true, 16, JSON_THROW_ON_ERROR);
        if (!is_array($entries)) throw new \InvalidArgumentException('Invalid tax catalog.');
        $catalog = [];
        foreach ($entries as $id => $tax) {
            if (!is_string($id) || !preg_match('/^[a-f0-9]{32}$/D', $id)
                || !is_string($tax['name'] ?? null) || !is_string($tax['rate'] ?? null)) {
                throw new \InvalidArgumentException('Invalid company tax.');
            }
            $catalog[$id] = self::definition($tax['name'], $tax['rate']);
        }
        return $catalog;
    }

    public static function selection(array $ids, array $catalog): array {
        if (!array_is_list($ids)) throw new \InvalidArgumentException('Invalid tax selection.');
        foreach ($ids as $id) {
            if (!is_string($id) || !isset($catalog[$id])) {
                throw new \InvalidArgumentException('Tax not found in this company.');
            }
        }
        return array_values(array_unique($ids));
    }

    public static function forLine(array $row, array $catalog): array {
        $ids = array_unique(array_merge($row['product_tax_ids'], $row['quote_tax_ids']));
        $net = (int)round(CommercialMath::lineTotal((object)$row) * 100);
        $taxes = [];
        foreach ($ids as $id) {
            $tax = $catalog[$id];
            $taxes[] = $tax + ['id' => $id, 'cents' => (int)round($net * (float)$tax['rate'] / 100)];
        }
        return $taxes;
    }
}
