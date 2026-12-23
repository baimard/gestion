<?php if (!empty($_['supportCheck'])): ?>
    <?php print_unescaped($this->inc('content/supportReminder')); ?>
<?php endif; ?>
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
		<input disabled id="from" style="width:100%" type="text" value="" />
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
