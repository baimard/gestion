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
    <section class="gestion-card" id="gestion-announcement" aria-labelledby="gestion-announcement-title">
        <h2 id="gestion-announcement-title"><?php p($l->t('Qonto application: beta testers wanted')); ?></h2>
        <p><?php p($l->t('I am looking for beta testers for the Qonto application, with the aim of fully integrating it with Gestion.')); ?></p>
        <p><strong><?php p($l->t('Beta testing is open only to users based in France.')); ?></strong></p>
        <p><?php p($l->t('Your feedback will help shape the integration and test real-world workflows. If you would like to take part, contact me and tell me how you use Qonto and Gestion.')); ?></p>
        <p><a href="mailto:contact@cybercorp.fr?subject=Gestion%20-%20Qonto%20beta%20testing"><?php p($l->t('Join the beta testing')); ?></a></p>
    </section>
</div>
