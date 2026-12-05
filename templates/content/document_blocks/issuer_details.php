<?php $documentCompany = json_decode($_['configuration'])[0]; ?>
<table class="<?php p($_['documentKind'] === 'quote' ? 'table-mentions-signature' : 'table-mentions-signature-facture'); ?>">
    <tr><td class="cell-mentions">
        <p class="mentions-titre"><?php p(\OCA\Gestion\Service\StoredText::decode((string)$documentCompany->entreprise)); ?></p>
        <p class="mentions-ligne"><?php p(\OCA\Gestion\Service\StoredText::decode((string)$documentCompany->adresse)); ?></p>
        <p class="mentions-ligne"><?php p(\OCA\Gestion\Service\StoredText::decode(trim(($documentCompany->zip_code ?? '') . ' ' . ($documentCompany->city_name ?? '')))); ?></p>
        <?php if (($_['documentMode'] ?? '') === 'canada'): ?>
            <?php foreach (\OCA\Gestion\Service\QuebecTaxes::registrationLines($documentCompany, $l) as $line): ?>
                <p class="mentions-ligne"><?php p($line); ?></p>
            <?php endforeach; ?>
        <?php else: ?>
            <?php foreach (['legal_one' => 'SIRET', 'legal_two' => 'SIREN'] as $field => $label):
                $value = \OCA\Gestion\Service\StoredText::decode((string)($documentCompany->$field ?? '')); ?>
                <p class="mentions-ligne"><?php p(\OCA\Gestion\Service\BillingMode::allowsFacturX($_['documentMode'] ?? null)
                    ? \OCA\Gestion\Service\ElectronicInvoiceIdentifiers::documentLine($value, $label) : $value); ?></p>
            <?php endforeach; ?>
        <?php endif; ?>
    </td></tr>
</table>
