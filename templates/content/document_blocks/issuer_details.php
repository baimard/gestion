<?php
    use OCA\Gestion\Service\BillingMode;
    use OCA\Gestion\Service\DocumentTemplatePolicy;
    use OCA\Gestion\Service\ElectronicInvoiceIdentifiers;
    use OCA\Gestion\Service\QuebecTaxes;
    use OCA\Gestion\Service\StoredText;

    $documentCompany = json_decode($_['configuration'])[0];
    $fields = $_['issuerFields'] ?? DocumentTemplatePolicy::ISSUER_FIELD_DEFAULTS;
    $mode = $_['documentMode'] ?? null;
    $decode = static fn ($value): string => trim(StoredText::decode((string)$value));
    $lines = [];

    if ($fields['address']) {
        $lines[] = $decode($documentCompany->adresse ?? '');
        $lines[] = $decode(($documentCompany->zip_code ?? '') . ' ' . ($documentCompany->city_name ?? ''));
    }
    foreach (['legal_one' => 'SIRET', 'legal_two' => 'SIREN'] as $field => $label) {
        if (!$fields[$field]) continue;
        if ($mode === 'canada') {
            array_push($lines, ...QuebecTaxes::registrationLines((object)[$field => $documentCompany->$field ?? ''], $l));
        } else {
            $value = $decode($documentCompany->$field ?? '');
            $lines[] = BillingMode::allowsFacturX($mode) ? ElectronicInvoiceIdentifiers::documentLine($value, $label) : $value;
        }
    }
    foreach (['email' => 'mail', 'phone' => 'telephone', 'vat_number' => 'vat_number'] as $field => $property) {
        if ($fields[$field]) $lines[] = $decode($documentCompany->$property ?? '');
    }
    $iban = $decode($documentCompany->iban ?? '');
    if ($fields['iban'] && $iban !== '') {
        $lines[] = $l->t('IBAN') . ' : ' . $iban;
    }
    $lines = array_filter($lines, static fn (string $line): bool => $line !== '');
    $name = $fields['name'] ? $decode($documentCompany->entreprise ?? '') : '';
    if ($name === '' && $lines === []) return;
?>
<table class="<?php p($_['documentKind'] === 'quote' ? 'table-mentions-signature' : 'table-mentions-signature-facture'); ?>">
    <tr><td class="cell-mentions">
        <?php if ($name !== ''): ?><p class="mentions-titre"><?php p($name); ?></p><?php endif; ?>
        <?php foreach ($lines as $line): ?><p class="mentions-ligne"><?php p($line); ?></p><?php endforeach; ?>
    </td></tr>
</table>
