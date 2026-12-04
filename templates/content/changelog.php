<div style="display: none;" id="modalConfig" class="modal" data-announcement-version="<?php p($_['announcementVersion'] ?? ''); ?>" role="dialog" aria-modal="true" aria-labelledby="gestion-release-title">
<div class="modal-content">
	<span class="modalClose" role="button" tabindex="0" aria-label="<?php p($l->t('Close')); ?>">&times;</span>
	<h2 id="gestion-release-title"><?php p($l->t('Welcome to GESTION')); ?> <?php p($_['appVersion']); ?></h2>

    <section aria-labelledby="gestion-v4-title">
        <h3 id="gestion-v4-title"><?php p($l->t('Billing in Gestion 4')); ?></h3>
        <p><?php p($l->t('Companies migrated from version 3 use France to keep their electronic invoicing settings. New companies start in Global mode.')); ?></p>
        <p><?php p($l->t('In My company, you can switch between Global for manual taxes, Canada for Québec GST and QST, and France for Factur-X. Existing documents keep their original tax rules.')); ?></p>
    </section>
    <section aria-labelledby="gestion-first-login">
        <h3 id="gestion-first-login"><?php p($l->t('Getting started')); ?></h3>
        <p><?php p($l->t('Check your company details, add a customer and create your first quote. The guided tour walks you through these steps.')); ?></p>
        <button type="button" class="primary" data-start-guide><?php p($l->t('Guided tour')); ?></button>
        <button type="button" data-dismiss-guide><?php p($l->t('Close')); ?></button>
    </section>
    <a class="gestion-author-link" href="https://aimard.pro" target="_blank" rel="noopener noreferrer">
        <img src="<?php p(image_path('gestion', 'benjamin-aimard.png')); ?>" width="60" height="60" alt="">
        <span><strong><?php p($l->t('Personal website of Benjamin AIMARD')); ?></strong><small>aimard.pro</small></span>
        <span class="material-symbols-outlined" aria-hidden="true">open_in_new</span>
    </a>

</div>

</div>

<div id="modalMail" class="modal">
	<div class="modal-content">
		<span class="modalClose">&times;</span>
		<h2><?php p($l->t('Send an email')); ?></h2>
		<label for="from"><?php p($l->t('From')); ?></label>
		<input disabled id="from"style="width:100%" type="text" value="" />true
		<label for="to"><?php p($l->t('To')); ?></label>
		<input required id="to"style="width:100%" type="text" value="" title="<?php p($l->t('Separate multiple recipients by ";"')); ?>" />
		<label for="Cc"><?php p($l->t('Cc')); ?></label>
		<input id="Cc"style="width:100%" type="text" value="" title="<?php p($l->t('Empty if not used')); ?>" />
		<label for="subject"><?php p($l->t('Subject')); ?></label>
		<input required id="subject" style="width:100%" type="text" value="<?php p($l->t('Your invoice/quote')); ?>" />
		<label for="body"><?php p($l->t('Body')); ?></label>
		<textarea required style="width:100%" id="body">
			<?php p($l->t('Dear,')); ?>
			<br/>
			<?php p($l->t('Attached to this email you will find a new document.')); ?>
			<br/>
			<?php p($l->t('Best regards,')); ?>
		</textarea>
		<button id="sendmail"><?php p($l->t('Send')); ?></button>
	</div>
</div>

<div id="ConfigurationHelp" class="modal">
	<div class="modal-content">
		<span class="modalClose">&times;</span>
		<h2><?php p($l->t('Configuration help')); ?></h2>
		<hr/>
		<h2><?php p($l->t('Company name')); ?></h2>
		<div class="ConfigurationHelp"><?php p($l->t('This is the name of the company that will appear in the footer of your quote and invoice. For example, you can set: "Company: Cybercorp" or just "Cybercorp".')); ?></div>
		<h2><?php p($l->t('Your company contact first name')); ?></h2>
		<div class="ConfigurationHelp"><?php p($l->t('First name appears in the Quote/Invoice header as a contact.')); ?></div>
		<h2><?php p($l->t('Your company contact last name')); ?></h2>
		<div class="ConfigurationHelp"><?php p($l->t('Last name appears in the Quote/Invoice header as a contact.')); ?></div>
		<h2><?php p($l->t('Company legal information line one')); ?></h2>
		<div class="ConfigurationHelp"><?php p($l->t('This is the first line in the footer of your Quote/Invoice with all legal information you need.')); ?></div>
		<h2><?php p($l->t('Company legal information line two')); ?></h2>
		<div class="ConfigurationHelp"><?php p($l->t('This is the second line in the footer of your Quote/Invoice with all legal information you need.')); ?></div>
		<h2><?php p($l->t('Your company address')); ?></h2>
		<div class="ConfigurationHelp"><?php p($l->t('Show company address in the Quote/Invoice header.')); ?></div>
		<h2><?php p($l->t('Your company phone')); ?></h2>
		<div class="ConfigurationHelp"><?php p($l->t('Show phone number in the Quote/Invoice header.')); ?></div>
		<h2><?php p($l->t('Your company email')); ?></h2>
		<div class="ConfigurationHelp"><?php p($l->t('E-mail address which appears in the header of the Quote/Invoice.')); ?></div>
		<h2><?php p($l->t('Your company VAT rate')); ?></h2>
		<div class="ConfigurationHelp"><?php p($l->t('Global Default VAT rate apply to your Quote/Invoice (globally), to change it, just insert VAT rate amount without the percent sign.')); ?></div>	
		<h2><?php p($l->t('Automatically generated invoice number')); ?></h2>
		<div class="ConfigurationHelp"><?php p($l->t('Activate this option for an automatically generated invoice number. To enter your own invoice number, deactivate this option. The option can be activated and deactivated at any time.')); ?></div>	
		<h2><?php p($l->t('Global default Currency')); ?></h2>
		<div class="ConfigurationHelp"><?php p($l->t('Global currency for the application.')); ?></div>
		<h2><?php p($l->t('Legal disclaimer/mentions')); ?></h2>
		<div class="ConfigurationHelp"><?php p($l->t('Legal disclaimer/mentions you need in your footer - before company information.')); ?></div>
	</div>
</div>
