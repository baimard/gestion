<?php

declare(strict_types=1);
namespace OCA\Gestion\Service;

final class BackupFormat {
    public const TABLES = ['configuration', 'client', 'produit', 'devis', 'facture', 'produit_devis'];
    public static function decode(string $content): array {
        if (strlen($content) > 20 * 1024 * 1024) throw new \InvalidArgumentException('Backup exceeds 20 MB.');
        try { $data = json_decode($content, true, 64, JSON_THROW_ON_ERROR); }
        catch (\JsonException $e) { throw new \InvalidArgumentException('Invalid JSON backup. Legacy text backups cannot be restored safely.'); }
        if (($data['format'] ?? '') !== 'gestion-backup' || ($data['version'] ?? null) !== 1 || !is_array($data['tables'] ?? null)) {
            throw new \InvalidArgumentException('Unsupported backup format.');
        }
        foreach (self::TABLES as $table) {
            if (!isset($data['tables'][$table]) || !is_array($data['tables'][$table]) || array_values($data['tables'][$table]) !== $data['tables'][$table]) throw new \InvalidArgumentException('Missing backup table: ' . $table);
            $ids = [];
            foreach ($data['tables'][$table] as $row) {
                if (!is_array($row) || !isset($row['id']) || !ctype_digit((string)$row['id']) || (int)$row['id'] < 1 || isset($ids[$row['id']])) throw new \InvalidArgumentException('Invalid or duplicate record identifier.');
                if (isset($row['tax_snapshot'])) {
                    $detail = json_decode((string)$row['tax_snapshot'], true, 16, JSON_THROW_ON_ERROR);
                    BillingMode::checkQuebecTax($detail['treatment'] ?? '', false);
                    if (!is_int($detail['net'] ?? null) || !is_array($detail['taxes'] ?? null)) throw new \InvalidArgumentException('Invalid tax snapshot.');
                    foreach ($detail['taxes'] as $tax) {
                        if (!in_array($tax['name'] ?? '', ['GST','QST'], true) || !is_int($tax['rate'] ?? null) || !is_int($tax['cents'] ?? null)) throw new \InvalidArgumentException('Invalid tax snapshot.');
                    }
                }
                if (isset($row['billing_mode']) && $row['billing_mode'] !== 'legacy') BillingMode::check((string)$row['billing_mode']);
                if (isset($row['quebec_tax'])) BillingMode::checkQuebecTax((string)$row['quebec_tax'], in_array($table, ['produit', 'produit_devis'], true));
                foreach ($row as $value) if (!is_scalar($value) && $value !== null) throw new \InvalidArgumentException('Invalid backup value.');
                $ids[$row['id']] = true;
            }
        }
        $tables = $data['tables'];
        $indices = [];
        foreach ($tables as $name => $rows) {
            if (!in_array($name, self::TABLES, true)) throw new \InvalidArgumentException('Unknown backup table.');
            $indices[$name] = array_column($rows, null, 'id');
        }
        $catalogs = [];
        $senderProfiles = [];
        foreach ($tables['configuration'] as $row) {
            $catalogs[$row['id']] = CompanyTaxes::catalog($row['tax_catalog'] ?? null);
            $stored = $row['sender_profiles'] ?? null;
            if ($stored !== null && !is_string($stored)) throw new \InvalidArgumentException('Invalid sender profiles.');
            $senderProfiles[$row['id']] = SenderProfile::decode($stored);
        }
        foreach (self::TABLES as $name) foreach ($tables[$name] as $row) {
            if ($name === 'configuration') continue;
            $company = $row['id_configuration'] ?? 0;
            if (!isset($indices['configuration'][$company])) throw new \InvalidArgumentException('Missing company.');
            if (isset($row['custom_tax_ids'])) {
                $ids = json_decode($row['custom_tax_ids'], true, 16, JSON_THROW_ON_ERROR);
                if (!is_array($ids)) throw new \InvalidArgumentException('Invalid tax selection.');
                CompanyTaxes::selection($ids, $catalogs[$company]);
            }
            if (isset($row['custom_tax_snapshot'])) {
                $taxes = json_decode($row['custom_tax_snapshot'], true, 16, JSON_THROW_ON_ERROR);
                if (!is_array($taxes) || !array_is_list($taxes)) throw new \InvalidArgumentException('Invalid tax snapshot.');
                foreach ($taxes as $tax) {
                    if (!is_string($tax['id'] ?? null) || !isset($catalogs[$company][$tax['id']])
                        || !is_string($tax['name'] ?? null) || !is_string($tax['rate'] ?? null) || !is_int($tax['cents'] ?? null)) {
                        throw new \InvalidArgumentException('Invalid tax snapshot.');
                    }
                    CompanyTaxes::definition($tax['name'], $tax['rate']);
                }
            }
            $profile = $row['sender_profile'] ?? '';
            if ($name === 'devis' && $profile !== '' && (!is_string($profile) || !isset($senderProfiles[$company][$profile]))) {
                throw new \InvalidArgumentException('Invalid sender profile reference.');
            }
            $refs = ['devis' => ['id_client' => 'client'], 'facture' => ['id_devis' => 'devis'], 'produit_devis' => ['devis_id' => 'devis', 'produit_id' => 'produit']][$name] ?? [];
            foreach ($refs as $field => $target) {
                if ($name === 'devis' && (int)($row[$field] ?? 0) === 0) continue;
                if (!isset($indices[$target][$row[$field] ?? 0]) || (int)$indices[$target][$row[$field]]['id_configuration'] !== (int)$company) throw new \InvalidArgumentException('Invalid cross-company reference.');
            }
            if (isset($row['discount'])) CommercialMath::discount($row['discount']);
        }
        foreach ($tables['configuration'] as $row) {
            foreach (['logo_height', 'logo_header_height', 'logo_footer_height'] as $field) {
                if (array_key_exists($field, $row) && (!ctype_digit((string)$row[$field]) || (int)$row[$field] > 600)) {
                    throw new \InvalidArgumentException('Logo maximum height must be between 0 and 600.');
                }
            }
        }
        return $tables;
    }
}
