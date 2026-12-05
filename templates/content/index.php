<?php
$mode = $_['companyMode'] ?? 'global';
$french = \OCA\Gestion\Service\BillingMode::allowsFacturX($mode);
$canadian = $mode === 'canada';
$global = $mode === 'global';
?>
<div id="contentTable">
    <div class="menu-content">
        <?php print_unescaped($this->inc('navigation/toggle')); ?>
        <a href="<?php echo($_['url']['index']); ?>"><span class="material-symbols-outlined">home</span></a>
        <span class="material-symbols-outlined">chevron_right</span>
        <span><?php p($l->t('Customer'));?></span>
        <span class="material-symbols-outlined">chevron_right</span>
        <button style="margin-left:3px;" type="button"  id="newClient"><?php p($l->t('Add customer'));?></button>
        <span class="gestion-table-help-actions">
            <button style="margin-left:3px;" type="button" id="importContact"><span class="material-symbols">person_add</span> <?php p($l->t('Import from Contacts'));?></button>
        </span>
    </div>
    <table id="client" class="display tabledt" style="font-size:11px;">
        <thead>
            <tr>
                <th <?php if ($french): ?>title="<?php p($l->t('Enter the customer company or legal business name. In France, the buyer identity must appear on invoices.'));?>"<?php endif; ?>><?php p($l->t('Company'));?></th>
                <th class="help-heading" title="<?php p($l->t('Enter the customer first name. Use it with the last name for an individual customer or contact.'));?>"><?php p($l->t('First name'));?></th>
                <th <?php if ($french): ?>title="<?php p($l->t('Enter the customer last name. In France, an individual buyer must be identified by name on the invoice.'));?>"<?php endif; ?>><?php p($l->t('Last name'));?></th>
                <th title="<?php p($french ? $l->t('Optional free text. Enter the 14-digit SIRET of the customer establishment, if available.') : $l->t('Enter additional legal information to display on customer documents, such as legal form, registration details or a specific legal notice.')); ?>"><?php p($french ? 'SIRET' : ($global ? $l->t('Legal One') : $l->t('Legal information'))); ?></th>
                <th title="<?php p($french ? $l->t('Optional free text. Enter the nine-digit SIREN of the customer company, if available.') : ($canadian ? $l->t('Enter the customer business identifier, such as a Québec enterprise number (NEQ), if available.') : $l->t('Enter the customer business identifier.'))); ?>"><?php p($french ? 'SIREN' : ($canadian ? $l->t('Business identifier') . ' (NEQ)' : $l->t('Legal Two'))); ?></th>
                <th title="<?php p($french ? $l->t('Enter the customer intra-Community VAT number when applicable.') : ($canadian ? $l->t('The customer tax number is optional. Enter your own GST and QST registration numbers in My company.') : $l->t('Optional tax registration information supplied by the customer.'))); ?>"><?php p($french ? $l->t('Intra-community VAT') : $l->t('Tax registration number')); ?></th>
                <th <?php if ($french): ?>title="<?php p($l->t('Enter a customer contact phone number, preferably with its international country prefix. This is contact information and is not a general mandatory invoice field in France.'));?>"<?php endif; ?>><?php p($l->t('Phone number'));?></th>
                <th <?php if ($french): ?>title="<?php p($l->t('Enter a valid customer email address used for contact and document delivery. This is not a general mandatory invoice field in France.'));?>"<?php endif; ?>><?php p($l->t('Email'));?></th>
                <th <?php if ($french): ?>title="<?php p($l->t('Enter the street and number of the customer address. In France, the buyer address and any distinct billing address must appear on invoices.'));?>"<?php endif; ?>><?php p($l->t('Address'));?></th>
                <th <?php if ($french): ?>title="<?php p($l->t('Enter the postal code for the customer address. Use the 5-digit postal code for a standard French address.'));?>"<?php endif; ?>><?php p($l->t('Zip code'));?></th>
                <th <?php if ($french): ?>title="<?php p($l->t('Enter the city or locality of the customer address. It forms part of the mandatory buyer address on French invoices.'));?>"<?php endif; ?>><?php p($l->t('City name'));?></th>
                <th <?php if ($french): ?>title="<?php p($l->t('Enter the customer country using its ISO 3166-1 alpha-2 code, for example FR for France. Country information is required for structured electronic invoice addresses.'));?>"<?php endif; ?>><?php p($l->t('Country code'));?></th>
                <th class="help-heading" title="<?php p($l->t('Use this column to delete the customer record. Deletion cannot be used to replace legally required invoice retention.'));?>"><?php p($l->t('Actions'));?></th>
            </tr>
        </thead>
        <tbody>
        </tbody>
    </table>
</div>
