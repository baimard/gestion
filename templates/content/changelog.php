<div style="display: none;" id="modalConfig" class="modal" data-announcement-version="<?php p($_['announcementVersion'] ?? ''); ?>" role="dialog" aria-modal="true" aria-labelledby="gestion-release-title">
<div class="modal-content">
	<span class="modalClose" role="button" tabindex="0" aria-label="<?php p($l->t('Close')); ?>">&times;</span>
	<h2 id="gestion-release-title"><?php p($l->t('Welcome to GESTION')); ?> <?php p($_['appVersion']); ?></h2>

    <section aria-labelledby="gestion-v4-title">
        <h3 id="gestion-v4-title"><?php p($l->t('Discover Gestion 4')); ?></h3>
        <p><?php p($l->t('Choose a billing mode for each company and follow a quote through to its invoice.')); ?></p>
        <button type="button" class="primary" data-start-guide><?php p($l->t('Guided tour')); ?></button>
        <button type="button" data-dismiss-guide><?php p($l->t('Skip tour')); ?></button>
    </section>
    <section id="gestion-announcement" aria-labelledby="gestion-announcement-title" style="font-size:14px;margin-bottom:20px;">
        <h3 id="gestion-announcement-title"><?php p($l->t('Qonto application: beta testers wanted')); ?></h3>
        <p><?php p($l->t('I am looking for beta testers for the Qonto application, with the aim of fully integrating it with Gestion.')); ?></p>
        <p><strong><?php p($l->t('Beta testing is open only to users based in France.')); ?></strong></p>
        <p><?php p($l->t('Your feedback will help shape the integration and test real-world workflows. If you would like to take part, contact me and tell me how you use Qonto and Gestion.')); ?></p>
        <p><a href="mailto:contact@cybercorp.fr?subject=Gestion%20-%20Qonto%20beta%20testing"><?php p($l->t('Join the beta testing')); ?></a></p>
    </section>

	<hr />

	<p style="font-size:16px;margin-bottom:20px;">
		<?php p($l->t('Gestion is developed and maintained by its author in his free time. Your support helps keep the project active, improve the application and answer users. If Gestion is useful to you, you can support the project by buying the author a coffee. Even a €1 contribution is a meaningful gesture and helps the project move forward.')); ?>
		<strong><a href="https://www.buymeacoffee.com/benjaminaimard" target="_blank" rel="noopener noreferrer"><?php p($l->t('Support Gestion by buying a coffee')); ?></a></strong> &#9749;
	</p>

	<p style="margin-bottom:20px;"><?php p($l->t('If you need documentation, follow this link')); ?> &#128073; 
		<a href="https://baimard.github.io/gestion/"><?php p($l->t('Documentation')); ?></a>
	<br/>	<?php p($l->t('Others questions?')); ?> &#128073; 
		<a href="mailto:contact@cybercorp.fr"><?php p($l->t('Contact')); ?></a>
	<br/>	<?php p($l->t('Leave me a comment, but only if you like this application :)')); ?> &#128073; 
		<a href="https://apps.nextcloud.com/apps/gestion"><?php p($l->t('Nextcloud apps')); ?></a>
	<br/>	<?php p($l->t('Want to talk with the community?')); ?> &#128073; 
		<a href="https://github.com/baimard/gestion/discussions"><?php p($l->t('Git discussion')); ?></a>
	<br/>	<?php p($l->t('Have an issue?')); ?> &#128073; 
		<a href="https://github.com/baimard/gestion/issues"><?php p($l->t('Git discussion')); ?></a>
	</p>

	<hr />
	<h2><?php p($l->t('Newsletter')); ?></h2>
	<p style="font-size:14px;"><?php p($l->t('This version adds data recovery, document protection and a refreshed Nextcloud workspace.')); ?></p>
	<ul style="font-size:14px;margin-bottom:20px;">
        <li><?php p($l->t('Back up your companies and restore them safely into new companies.')); ?></li>
        <li><?php p($l->t('Finalize documents and protect linked customer, product and company data.')); ?></li>
        <li><?php p($l->t('Apply commercial discounts per line, including in PDF and Factur-X calculations.')); ?></li>
        <li><?php p($l->t('Choose the display precision for prices and quantities without truncating stored values.')); ?></li>
        <li><?php p($l->t('Review changes by date and author in the company history.')); ?></li>
        <li><?php p($l->t('Import customers from accessible Nextcloud address books and detect duplicates.')); ?></li>
	</ul>

	<hr/>
	<h2><?php p($l->t('Changelog')); ?></h2>
	<h3><?php p($l->t('Version')); ?> <?php p($_['appVersion']); ?></h3>
	<p style="font-size:14px;"><?php p($l->t('This version adds data recovery, document protection and a refreshed Nextcloud workspace.')); ?></p>
	<p><a href="https://github.com/baimard/gestion/releases"><?php p($l->t('Releases')); ?></a></p>

	<hr/>
	<h2><?php p($l->t('Special thanks to:')); ?></h2>
	<ul>
		<li><a href="https://www.avocat-rainio.com" target="_blank" rel="noopener noreferrer">Timo RAINIO</a> - <?php p($l->t('for the big work on legal notice for France')); ?></li>
		<li><?php p($l->t('The MIAGE class at the University of Bordeaux - for the extraordinary work on the application this year')); ?></li>
		<li>Aaron Stevens - <?php p($l->t('for the coffee ;)')); ?></li>
		<li>@CarlKDE - <?php p($l->t('for the coffee ;)')); ?></li>
		<li>little5bull - <?php p($l->t('for the coffee ;)')); ?></li>
		<li>Someone - <?php p($l->t('for the coffee ;)')); ?></li>
		<li>somerandomNCuser - <?php p($l->t('for the coffee ;)')); ?></li>
		<li><a href="https://github.com/OursSansPlus" target="_blank" rel="noopener noreferrer">OursSansPlus</a> - <?php p($l->t('for the coffee ;)')); ?></li>
	</ul>
	<h3><?php p($l->t('GitHub contributors')); ?></h3>
	<ul>
		<li><a href="https://github.com/Valdnet" target="_blank" rel="noopener noreferrer">Valdnet</a></li>
		<li><a href="https://github.com/rakekniven" target="_blank" rel="noopener noreferrer">rakekniven</a></li>
		<li><a href="https://github.com/timkrief" target="_blank" rel="noopener noreferrer">timkrief</a></li>
		<li><a href="https://github.com/xtofpic" target="_blank" rel="noopener noreferrer">xtofpic</a></li>
		<li><a href="https://github.com/ByrmGkcn" target="_blank" rel="noopener noreferrer">ByrmGkcn</a></li>
		<li><a href="https://github.com/roliverio" target="_blank" rel="noopener noreferrer">roliverio</a></li>
		<li><a href="https://github.com/relisiuol" target="_blank" rel="noopener noreferrer">relisiuol</a></li>
		<li><a href="https://github.com/freed40" target="_blank" rel="noopener noreferrer">freed40</a></li>
		<li><a href="https://github.com/p-bo" target="_blank" rel="noopener noreferrer">p-bo</a></li>
	</ul>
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
