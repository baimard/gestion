<div id="contentTable" class="gestion-legal">
    <header class="gestion-page-heading">
        <div class="gestion-heading-title">
            <?php print_unescaped($this->inc('navigation/toggle')); ?>
            <div><h1><?php p($l->t('Legal notice')); ?></h1>
            <p><?php p($l->t('Choose a billing mode to see how to set up your company and what to check on an invoice.')); ?></p></div>
        </div>
    </header>
    <div class="gestion-legal-cards">
        <a class="gestion-card gestion-legal-link" href="<?php p($_['url']['billingGuides']['global']); ?>">
            <span class="gestion-section-icon material-symbols-outlined" aria-hidden="true">public</span>
            <h2><?php p($l->t('Global')); ?></h2>
            <p><?php p($l->t('Manual taxes and PDF invoices')); ?></p>
            <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
        </a>
        <a class="gestion-card gestion-legal-link" href="<?php p($_['url']['billingGuides']['france']); ?>">
            <span class="gestion-section-icon gestion-country-flag" aria-hidden="true">🇫🇷</span>
            <h2><?php p($l->t('France')); ?></h2>
            <p><?php p($l->t('French VAT and Factur-X electronic invoices')); ?></p>
            <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
        </a>
        <a class="gestion-card gestion-legal-link" href="<?php p($_['url']['billingGuides']['canada']); ?>">
            <span class="gestion-section-icon gestion-country-flag" aria-hidden="true">🇨🇦</span>
            <h2><?php p($l->t('Canada — Québec')); ?></h2>
            <p><?php p($l->t('Ordinary Québec invoices with GST and QST')); ?></p>
            <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
        </a>
    </div>
    <aside class="gestion-legal-footnote">
        <h2><span aria-hidden="true">🇫🇷</span> <?php p($l->t('French legal reference')); ?></h2>
        <p><a href="<?php p($_['url']['france']); ?>"><?php p($l->t('Read the legal notice for France')); ?></a>
        · <?php p($l->t('By %s, lawyer', ['Timo RAINIO'])); ?> · <?php p($l->t('Last updated on 16 May 2022')); ?></p>
        <p><?php p($l->t('If you want to contribute to this section just contact me by mail')); ?> <a href="mailto:benjamin@cybercorp.fr">Benjamin A.</a></p>
    </aside>
</div>
