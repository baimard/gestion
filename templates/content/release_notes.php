<div id="contentTable" class="gestion-project-page">
    <header class="gestion-page-heading">
        <div class="gestion-heading-title">
            <?php print_unescaped($this->inc('navigation/toggle')); ?>
            <h1><?php p($l->t('Release notes')); ?></h1>
        </div>
    </header>
    <section class="gestion-card">
        <h2>Gestion <?php p($_['appVersion']); ?></h2>
        <ul>
            <li><?php p($l->t('In the invoice list, you can change the date of service on a draft without changing the quote, issue date or payment due date.')); ?></li>
            <li><?php p($l->t('In Statistics, choose a month to see the taxes on finalized invoices by billing profile, rate and currency.')); ?></li>
            <li><?php p($l->t('Draft invoices use the latest company details and can use their own sender profile. Finalized documents keep their presentation.')); ?></li>
            <li><?php p($l->t('Review or remove each company logo in My company.')); ?></li>
            <li><?php p($l->t('The Bank menu opens electronic invoicing and monthly bank transactions for Qonto.')); ?></li>
            <li><?php p($l->t('The save folder and document templates are in My company settings.')); ?></li>
            <li><?php p($l->t('Companies migrated from version 3 use France to keep their electronic invoicing settings. New companies start in Global mode.')); ?></li>
            <li><?php p($l->t('Canada mode shows GST and QST separately on ordinary Québec invoices. Quotes and invoices keep their original tax rules when the company changes mode.')); ?></li>
            <li><?php p($l->t('A guided tour takes you from setting up your company to issuing your first invoice.')); ?></li>
            <li><?php p($l->t('Creating a company opens its details form. The Legal notice page has a guide for each billing mode.')); ?></li>
        </ul>
    </section>
    <details class="gestion-card">
        <summary>Gestion 3.x</summary>
        <ul>
            <li><?php p($l->t('Back up your companies and restore them safely into new companies.')); ?></li>
            <li><?php p($l->t('Finalize documents and protect linked customer, product and company data.')); ?></li>
            <li><?php p($l->t('Apply commercial discounts per line, including in PDF and Factur-X calculations.')); ?></li>
            <li><?php p($l->t('Choose the display precision for prices and quantities without truncating stored values.')); ?></li>
            <li><?php p($l->t('Review changes by date and author in the company history.')); ?></li>
            <li><?php p($l->t('Import customers from accessible Nextcloud address books and detect duplicates.')); ?></li>
        </ul>
        <p><a href="https://github.com/baimard/gestion/releases"><?php p($l->t('Previous releases on GitHub')); ?></a></p>
    </details>
</div>
