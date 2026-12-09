<?php
$canadian = ($_['companyMode'] ?? '') === 'canada';
$french = \OCA\Gestion\Service\BillingMode::allowsFacturX($_['companyMode'] ?? null);
$sections = ['general' => $l->t('General'), 'invoicing' => $l->t('Invoicing')];
if (($_['companyMode'] ?? '') === 'france') {
    $sections['electronic-invoicing'] = $l->t('Electronic invoicing');
}
$sections['logos'] = $l->t('Logos');
?>
<dialog id="configuration_modal" aria-labelledby="configuration-title">
    <div class="configuration-dialog-header">
        <h2 id="configuration-title"><?php p($l->t('Company settings')); ?></h2>
        <button type="button" class="modalClose" aria-label="<?php p($l->t('Close')); ?>">&times;</button>
    </div>
    <div class="configuration-modal-layout">
        <nav class="configuration-section-navigation" aria-label="<?php p($l->t('Company settings sections')); ?>">
            <select class="configuration-section-select" aria-label="<?php p($l->t('Company settings sections')); ?>">
                <?php foreach ($sections as $id => $label): ?>
                    <option value="configuration-<?php p($id); ?>"><?php p($label); ?></option>
                <?php endforeach; ?>
            </select>
            <?php foreach ($sections as $id => $label): ?>
                <a class="configuration-section-link" href="#configuration-<?php p($id); ?>" <?php if ($id === 'general'): ?>aria-current="true"<?php endif; ?>><?php p($label); ?></a>
            <?php endforeach; ?>
        </nav>
			<div class="configuration-sections">
				<section id="configuration-general" class="configuration-section" tabindex="-1">
					<h2><?php p($l->t('General'));?></h2>
					<div title="<?php p($l->t('Name of the company that will appear in the footer of your quote and invoice.')); ?>" class="configuration-global"><label class="configuration" for="entreprise"><span class="material-symbols-outlined">store</span><?php p($l->t('Company name'));?></label><input type="text" id="entreprise" placeholder="<?php p($l->t('Your company name')); ?>" class="configuration-content editableConfiguration" data-table="configuration" data-column="entreprise" data-id=""  /></div>
					<div class="configuration-global"><label class="configuration" for="prenom"><?php p($l->t('First name'));?></label><input type="text" id="prenom" placeholder="<?php p($l->t('Your company contact first name')); ?>" class="configuration-content editableConfiguration" data-table="configuration" data-column="prenom" data-id="" /></div>
					<div class="configuration-global"><label class="configuration" for="nom"><?php p($l->t('Last name'));?></label><input type="text" id="nom" placeholder="<?php p($l->t('Your company contact last name')); ?>" class="configuration-content editableConfiguration" data-table="configuration" data-column="nom" data-id="" /></div>
					<div class="configuration-global"><label class="configuration" for="adresse"><?php p($l->t('Address'));?></label><input type="text" id="adresse" placeholder="<?php p($l->t('Your company address')); ?>" class="configuration-content editableConfiguration" data-table="configuration" data-column="adresse" data-id="" /></div>
					<div class="configuration-global"><label class="configuration" for="zip_code"><?php p($l->t('Zip code'));?></label><input type="text" id="zip_code" class="configuration-content editableConfiguration" data-table="configuration" data-column="zip_code" data-id="" /></div>
					<div class="configuration-global"><label class="configuration" for="city_name"><?php p($l->t('City name'));?></label><input type="text" id="city_name" placeholder="<?php p($l->t('Your company city name')); ?>" class="configuration-content editableConfiguration" data-table="configuration" data-column="city_name" data-id="" /></div>
					<div class="configuration-global"><label class="configuration" for="legal_one"><?php p($canadian ? $l->t('GST registration number') : ($french ? 'SIRET' : $l->t('Legal One')));?></label><input type="text" id="legal_one" <?php if ($french): ?>inputmode="numeric" data-french-registration<?php endif; ?> <?php p($canadian || $french ? 'data-legacy-hint' : 'placeholder'); ?>="<?php p($l->t('Company legal information line one')); ?>" class="configuration-content editableConfiguration" data-table="configuration" data-column="legal_one" data-id="" /></div>
					<div class="configuration-global"><label class="configuration" for="legal_two"><?php p($canadian ? $l->t('QST registration number') : ($french ? 'SIREN' : $l->t('Legal Two')));?></label><input type="text" id="legal_two" <?php if ($french): ?>inputmode="numeric" data-french-registration<?php endif; ?> <?php p($canadian || $french ? 'data-legacy-hint' : 'placeholder'); ?>="<?php p($l->t('Company legal information line two')); ?>" class="configuration-content editableConfiguration" data-table="configuration" data-column="legal_two" data-id="" /></div>
                <?php if (!$french): ?>
                    <p class="gestion-hint"><?php p($l->t('These two fields accept free text and can be left blank.')); ?></p>
                <?php endif; ?>
					<div class="configuration-global"><label class="configuration" for="telephone"><?php p($l->t('Cellphone'));?></label><input type="text" id="telephone" placeholder="<?php p($l->t('Your company phone')); ?>" class="configuration-content editableConfiguration" data-table="configuration" data-column="telephone" data-id="" /></div>
					<div class="configuration-global"><label class="configuration" for="mail"><?php p($l->t('Mail'));?></label><input type="text" id="mail" placeholder="<?php p($l->t('Your company email')); ?>" class="configuration-content editableConfiguration" data-table="configuration" data-column="mail" data-id="" /></div>
                <?php if (!$canadian): ?>
					<div class="configuration-global"><label class="configuration" for="vat_number"><?php p($l->t('VAT number'));?></label><input type="text" id="vat_number" placeholder="<?php p($l->t('Your company vat number')); ?>" class="configuration-content editableConfiguration" data-table="configuration" data-column="vat_number" data-id="" /></div>
                <?php endif; ?>
					<div class="configuration-global"><label class="configuration" for="iban"><?php p($l->t('IBAN'));?></label><input type="text" id="iban" <?php if (empty($_['canManageSenderProfiles'])) echo 'readonly'; ?> class="configuration-content editableConfiguration" data-table="configuration" data-column="iban" data-id="" /></div>
				</section>
				<section id="configuration-invoicing" hidden class="configuration-section" tabindex="-1">
					<h2><?php p($l->t('Invoicing'));?></h2>
                <?php if (!empty($_['canManageSenderProfiles']) && \OCA\Gestion\Service\CompanyTaxes::supported($_['companyMode'])): ?>
                    <?php print_unescaped($this->inc('content/company_taxes')); ?>
                <?php endif; ?>
                <?php if ($_['companyMode'] !== 'canada'): ?>
					<div class="configuration-global"><label class="configuration" for="tva_default"><?php p($l->t('VAT Default'));?></label><input type="number" id="tva_default" class="configuration-content editableConfiguration" data-table="configuration" data-column="tva_default" data-id="" /> %</div>
                <?php endif; ?>
                    <div class="configuration-global"><label class="configuration" for="facture_prefixe"><?php p($l->t('Invoice prefix'));?></label><input type="text" id="facture_prefixe" class="configuration-content editableConfiguration" data-table="configuration" data-column="facture_prefixe" data-id="" /></div>
					<div class="configuration-global"><label class="configuration" for="currency"><?php p($l->t('Currency Select'));?></label><select id="currency" class="configuration-content editableConfigurationSelect" data-table="configuration" data-column="devise" data-id=""></select></div>
					<div class="configuration-global"><label class="configuration" for="format"><?php p($l->t('Format Select'));?></label><select id="format" class="configuration-content editableConfigurationSelect" data-table="configuration" data-column="format" data-id=""></select></div>
					<div class="configuration-global"><label class="configuration" for="mentions_default"><?php p($l->t('Mentions Default'));?></label><textarea id="mentions_default" placeholder="<?php p($l->t('All Legal mentions, disclaimer or everything you want to place in the footer.')); ?>" class="configuration-content editableConfiguration" data-table="configuration" data-column="mentions_default" data-id="" rows="5"></textarea></div>
				</section>
                <?php if (($_['companyMode'] ?? '') === 'france'): ?>
                <section id="configuration-electronic-invoicing" hidden class="configuration-section" tabindex="-1">
					<h2><?php p($l->t('Electronic invoicing platform'));?></h2>
                    <p class="configuration-hint"><?php p($l->t('Factur-X generation and download remain available without Qonto.')); ?></p>
                    <div class="configuration-global">
                        <label class="configuration" for="einvoice_provider"><?php p($l->t('Approved platform')); ?></label>
                        <select id="einvoice_provider" class="configuration-content">
                            <option value=""><?php p($l->t('No platform')); ?></option>
                            <option value="qonto">Qonto</option>
                        </select>
                    </div>
                    <div id="einvoice-provider-qonto" hidden data-company="<?php p($_['CurrentCompany']); ?>">
                        <div class="configuration-global">
                            <label class="configuration" for="qonto-login"><?php p($l->t('Qonto API login')); ?></label>
                            <input class="configuration-content" id="qonto-login" autocomplete="off">
                        </div>
                        <div class="configuration-global">
                            <label class="configuration" for="qonto-key"><?php p($l->t('Organization API key')); ?></label>
                            <input class="configuration-content" id="qonto-key" type="password" autocomplete="new-password">
                        </div>
                        <details class="gestion-qonto-help">
                            <summary><?php p($l->t('Where can I find my Qonto API key?')); ?></summary>
                            <p><?php p($l->t('In the Qonto web app, select this company, then open Integrations and Partnerships → API key. Copy the API login and secret key. If the organization has no key yet, choose Generate.')); ?></p>
                            <a href="https://docs.qonto.com/guides/authentication/api-key" target="_blank" rel="noopener noreferrer"><?php p($l->t('Qonto documentation')); ?></a>
                        </details>
                        <p class="configuration-hint"><?php p($l->t('Qonto may link or create the invoice recipient during import.')); ?></p>
                        <div class="configuration-bank-option">
                            <input type="checkbox" id="qonto-bank" aria-describedby="qonto-bank-hint">
                            <label for="qonto-bank"><?php p($l->t('Allow read-only access to transactions, receipts and bank statements')); ?></label>
                            <p id="qonto-bank-hint" class="configuration-hint"><?php p($l->t('This option controls what Gestion displays. The organization API key keeps its Qonto permissions.')); ?></p>
                        </div>
                    </div>
                    <div class="configuration-provider-actions">
                        <button class="primary" type="button" id="save_einvoice_provider"><?php p($l->t('Save')); ?></button>
                        <span id="einvoice_provider_status" role="status"></span>
                    </div>
				</section>
                <?php endif; ?>
				<section id="configuration-logos" hidden class="configuration-section" tabindex="-1">
					<h2><?php p($l->t('Logos'));?></h2>
					<p><?php p($l->t('Set the width used for each logo in quotes, invoices and generated PDFs.'));?></p>
					<p><?php p($l->t('A maximum height of 0 means automatic height. Images are resized to fit both limits without being stretched.'));?></p>
					<p><?php p($l->t('The main logo is centered between the issuer and recipient. It fits within 300 × 240 pixels and shrinks further on small screens.'));?></p>
                    <?php if ($_['canManageSenderProfiles'] ?? false): ?>
                        <form class="gestion-company-logo-upload" method="post" data-company-logo data-company="<?php p($_['CurrentCompany']); ?>">
                            <label><?php p($l->t('Logo position')); ?>
                                <select name="position">
                                    <option value="main"><?php p($l->t('Main logo')); ?></option>
                                    <option value="header"><?php p($l->t('Header logo')); ?></option>
                                    <option value="footer"><?php p($l->t('Footer logo')); ?></option>
                                </select>
                            </label>
                            <?php foreach ($_['companyLogos'] as $position => $image): ?>
                                <div class="gestion-sender-logo-saved" data-company-logo-state data-position="<?php p($position); ?>" <?php if ($position !== 'main') echo 'hidden'; ?>>
                                    <img class="gestion-sender-logo" <?php if ($image === 'nothing') echo 'hidden'; else { ?>src="data:image/png;base64,<?php p($image); ?>"<?php } ?> alt="">
                                    <span><?php p($image === 'nothing' ? $l->t('No logo') : $l->t('Saved')); ?></span>
                                </div>
                            <?php endforeach; ?>
                            <label><?php p($l->t('Choose a logo')); ?>
                                <input name="logo_file" type="file" accept="image/png,image/jpeg" required>
                            </label>
                            <?php print_unescaped($this->inc('content/logo_upload_hint')); ?>
                            <div class="gestion-card-actions">
                                <button type="submit" class="primary"><?php p($l->t('Save logo')); ?></button>
                                <button type="button" data-remove-company-logo <?php if (($_['companyLogos']['main'] ?? 'nothing') === 'nothing') echo 'hidden'; ?>><?php p($l->t('Remove')); ?></button>
                            </div>
                            <p role="status"></p>
                        </form>
                    <?php endif; ?>
					<div class="configuration-logo-dimensions">
					<div class="configuration-global"><label class="configuration" for="logo_header_width"><?php p($l->t('Header logo width'));?></label><input type="number" min="40" max="600" step="10" id="logo_header_width" class="configuration-content editableConfiguration" data-table="configuration" data-column="logo_header_width" data-id="" /> px</div>
					<div class="configuration-global"><label class="configuration" for="logo_header_height"><?php p($l->t('Header logo maximum height'));?></label><input type="number" min="0" max="600" step="10" id="logo_header_height" class="configuration-content editableConfiguration" data-table="configuration" data-column="logo_header_height" data-id="" /> px</div>
					</div>
					<div class="configuration-logo-dimensions">
					<div class="configuration-global"><label class="configuration" for="logo_width"><?php p($l->t('Main logo width'));?></label><input type="number" min="40" max="600" step="10" id="logo_width" class="configuration-content editableConfiguration" data-table="configuration" data-column="logo_width" data-id="" /> px</div>
					<div class="configuration-global"><label class="configuration" for="logo_height"><?php p($l->t('Main logo maximum height'));?></label><input type="number" min="0" max="600" step="10" id="logo_height" class="configuration-content editableConfiguration" data-table="configuration" data-column="logo_height" data-id="" /> px</div>
					</div>
					<div class="configuration-logo-dimensions">
					<div class="configuration-global"><label class="configuration" for="logo_footer_width"><?php p($l->t('Footer logo width'));?></label><input type="number" min="40" max="600" step="10" id="logo_footer_width" class="configuration-content editableConfiguration" data-table="configuration" data-column="logo_footer_width" data-id="" /> px</div>
					<div class="configuration-global"><label class="configuration" for="logo_footer_height"><?php p($l->t('Footer logo maximum height'));?></label><input type="number" min="0" max="600" step="10" id="logo_footer_height" class="configuration-content editableConfiguration" data-table="configuration" data-column="logo_footer_height" data-id="" /> px</div>
					</div>
				</section>
        </div>
    </div>
</dialog>
