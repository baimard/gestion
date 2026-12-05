<div id="contentTable" class="gestion-legal gestion-legal-detail">
    <div class="gestion-legal-nav">
        <?php print_unescaped($this->inc('navigation/toggle')); ?>
        <a class="gestion-legal-back" href="<?php p($_['url']['legalnotice']); ?>"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span><?php p($l->t('Legal notice')); ?></a>
    </div>
    <article>
    <?php if ($_['guideMode'] === 'global'): ?>
        <header><h1><?php p($l->t('Global')); ?></h1><p><?php p($l->t('Manual taxes and PDF invoices')); ?></p></header>
        <section>
            <h2><?php p($l->t('Set up your company')); ?></h2>
            <p><?php p($l->t('Use Global when you issue ordinary PDFs and enter your own tax rates. Set the currency and default tax in My company, then enter your business name, address and the identifiers required where you trade.')); ?></p>
        </section>
        <section>
            <h2><?php p($l->t('Before issuing an invoice')); ?></h2>
            <p><?php p($l->t('Check the customer details, invoice date and number, payment terms, and the tax applied to each line. Include any wording required by your local tax authority in the document.')); ?></p>
            <p><?php p($l->t('Global leaves tax decisions to you. If the French electronic invoicing mandate covers a sale, review the France guide before issuing that invoice.')); ?></p>
        </section>
        <p><a href="<?php p($_['url']['billingGuides']['france']); ?>"><?php p($l->t('France')); ?></a></p>
    <?php elseif ($_['guideMode'] === 'france'): ?>
        <header><h1><span aria-hidden="true">🇫🇷</span> <?php p($l->t('France')); ?></h1><p><?php p($l->t('French VAT and Factur-X electronic invoices')); ?></p></header>
        <section>
            <h2><?php p($l->t('Set up your company')); ?></h2>
            <p><?php p($l->t('Enter the legal business name, address and VAT number where applicable. In the two legal information fields, enter “SIRET:” followed by the SIRET and “SIREN:” followed by the SIREN for inclusion in the electronic invoice.')); ?></p>
        </section>
        <section>
            <h2><?php p($l->t('Before issuing an invoice')); ?></h2>
            <p><?php p($l->t('Check the seller and buyer identities, invoice and supply dates, amounts, VAT treatment and payment terms. Assign each invoice a unique number in a continuous chronological sequence.')); ?></p>
            <p><?php p($l->t('France mode can generate a Factur-X PDF with embedded invoice data. If a transaction is covered by the electronic invoicing mandate, send it through an approved platform. Emailing the PDF alone does not fulfil that requirement.')); ?></p>
        </section>
        <section><h2><?php p($l->t('Official sources')); ?></h2><ul>
            <li><a href="https://entreprendre.service-public.gouv.fr/vosdroits/F31808"><?php p($l->t('Mandatory invoice information · Entreprendre Service Public')); ?></a></li>
            <li><a href="https://www.impots.gouv.fr/facturation-electronique-et-plateformes-agreees"><?php p($l->t('Electronic invoicing and approved platforms · DGFiP')); ?></a></li>
        </ul></section>
        <aside class="gestion-legal-footnote"><a href="<?php p($_['url']['france']); ?>"><?php p($l->t('Read the legal notice for France')); ?></a> · <?php p($l->t('By %s, lawyer', ['Timo RAINIO'])); ?> · <?php p($l->t('Last updated on 16 May 2022')); ?></aside>
    <?php else: ?>
        <header><h1><span aria-hidden="true">🇨🇦</span> <?php p($l->t('Canada — Québec')); ?></h1><p><?php p($l->t('Ordinary Québec invoices with GST and QST')); ?></p></header>
        <section>
            <h2><?php p($l->t('Set up your company')); ?></h2>
            <p><?php p($l->t('Canada mode covers ordinary Québec invoices. Enter your GST and QST registration numbers in the two legal information fields if you are registered. Set the default tax treatment and check it for each sale.')); ?></p>
            <p><?php p($l->t('For a sale subject to both taxes, Gestion calculates GST at 5%% and QST at 9.975%% on the price before tax. A taxable sale of CAD 1,000.00 gives CAD 50.00 in GST, CAD 99.75 in QST and a total of CAD 1,149.75.')); ?></p>
        </section>
        <section>
            <h2><?php p($l->t('What to show on a Québec invoice')); ?></h2>
            <p><?php p($l->t('For customers claiming input tax credits or refunds, Revenu Québec lists the information required by total sale amount, including tax. Identify the supplier, date and total. For QST, include a description of the goods or services and the applicable tax even below CAD 100.')); ?></p>
            <p><?php p($l->t('From CAD 100, include the applicable tax amounts and supplier registration numbers. From CAD 500, also identify the buyer and state the payment terms. Consult the official table for GST and QST requirements at each threshold.')); ?></p>
        </section>
        <section>
            <h2><?php p($l->t('Mandatory billing in specific sectors')); ?></h2>
            <p><?php p($l->t('Restaurants and taxi businesses subject to mandatory billing must use the sales recording system required by Revenu Québec. This mode produces ordinary invoices.')); ?></p>
        </section>
        <section><h2><?php p($l->t('Official sources')); ?></h2><ul>
            <li><a href="https://www.revenuquebec.ca/fr/entreprises/taxes/tpstvh-et-tvq/perception-de-la-tps-et-de-la-tvq/preparation-des-factures/"><?php p($l->t('Preparing invoices · Revenu Québec')); ?></a></li>
        </ul></section>
    <?php endif; ?>
        <footer><a class="button" href="<?php p($_['url']['config']); ?>"><?php p($l->t('My company')); ?></a></footer>
    </article>
</div>
