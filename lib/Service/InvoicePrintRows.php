<?php

declare(strict_types=1);

namespace OCA\Gestion\Service;

use NumberFormatter;

/** Format the saved invoice lines and Factur-X tax breakdown for the document tables. */
final class InvoicePrintRows {
    public static function fromInvoice(object $company, array $products, array $totals, string $mode = 'france'): array {
        $locale = ($company->format ?? '') ?: 'fr-FR';
        $currency = FacturXService::currency($company);
        $money = new NumberFormatter($locale, NumberFormatter::CURRENCY);
        $money->setTextAttribute(NumberFormatter::CURRENCY_CODE, $currency);
        $money->setAttribute(NumberFormatter::FRACTION_DIGITS, 2);
        $unit = clone $money;
        $unit->setAttribute(NumberFormatter::FRACTION_DIGITS, max(0, min(6, (int)($company->price_decimals ?? 2))));
        $quantity = new NumberFormatter($locale, NumberFormatter::DECIMAL);
        $quantity->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, max(0, min(6, (int)($company->quantity_decimals ?? 2))));
        $rows = ['products' => [], 'vat_totals' => [], 'grand_totals' => []];
        $l = \OCP\Util::getL10N('gestion');
        $extraGroups = [];
        $canadian = $mode === 'canada';
        if ($canadian) {
            $totals['vatLines'] = [];
            $totals['totalVAT'] = 0;
        }
        foreach ($products as $product) {
            if (!empty($product->header)) {
                $rows['products'][] = [$product->reference];
                continue;
            }
            $net = CommercialMath::lineTotal($product);
            $vat = (float)($product->vat ?? $product->tva ?? 20);
            $labels = [];
            $gross = $net;
            $taxes = $product->custom_taxes ?? [];
            if ($canadian) {
                $detail = $product->tax_detail;
                foreach ($detail->taxes as $tax) {
                    $taxes[] = (object)['id' => $tax->name, 'name' => $tax->name === 'GST' ? $l->t('GST') : $l->t('QST'),
                        'rate' => $tax->rate / 1000, 'cents' => $tax->cents];
                }
                if (!$detail->taxes) $labels[] = $detail->treatment === 'zero' ? $l->t('Zero-rated') : $l->t('Exempt');
            } else {
                $labels[] = $vat . ' %';
                $gross += $net * $vat / 100;
            }
            foreach ($taxes as $tax) {
                $label = $tax->name . ' ' . $tax->rate . ' %';
                $labels[] = $label;
                $key = $tax->id . ':' . $tax->rate;
                $extraGroups[$key] ??= ['label' => $label, 'quantity' => 0, 'base' => 0, 'cents' => 0];
                $extraGroups[$key]['quantity'] += (float)$product->quantite;
                $extraGroups[$key]['base'] += $net;
                $extraGroups[$key]['cents'] += $tax->cents;
                $gross += $tax->cents / 100;
            }
            $rows['products'][] = [
                $product->reference, $product->description, $product->comment ?: '-',
                $quantity->format((float)$product->quantite), $unit->formatCurrency((float)$product->prix_unitaire, $currency),
                (float)($product->discount ?? 0) . ' %', $money->formatCurrency($net, $currency),
                implode(' · ', $labels), $money->formatCurrency($gross, $currency),
            ];
        }
        foreach ($totals['vatLines'] as $group) {
            $rows['vat_totals'][] = [
                $quantity->format($group['quantity']), $money->formatCurrency($group['base'], $currency),
                $group['rate'] . ' %', $money->formatCurrency($group['amount'], $currency),
                $money->formatCurrency($group['base'] + $group['amount'], $currency),
            ];
        }
        foreach ($extraGroups as $group) {
            $amount = $group['cents'] / 100;
            $cells = [$quantity->format($group['quantity']), $money->formatCurrency($group['base'], $currency),
                $group['label'], $money->formatCurrency($amount, $currency)];
            if (!$canadian) $cells[] = $money->formatCurrency($group['base'] + $amount, $currency);
            $rows['vat_totals'][] = $cells;
            $totals['totalVAT'] += $amount;
        }
        $rows['grand_totals'][] = [
            $money->formatCurrency($totals['totalHT'], $currency),
            $money->formatCurrency($totals['totalVAT'], $currency),
            $money->formatCurrency($totals['totalHT'] + $totals['totalVAT'], $currency),
        ];
        return $rows;
    }
}
