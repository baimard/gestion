<div id="contentTable">
    <div class="menu-content">
        <?php print_unescaped($this->inc('navigation/toggle')); ?>
        <a href="<?php echo($_['url']['index']); ?>"><span class="material-symbols-outlined">home</span></a>
        <span class="material-symbols-outlined">chevron_right</span>
        <span><?php p($l->t('Legal notice'));?></span>
    </div>
    <h2><?php p($l->t('Legal notice')); ?></h2>
    <p><?php p($l->t('This section provides information pertaining to the use of this application under the legal framework applicable in various countries.')); ?></p>
    <p><?php p($l->t('If you want to contribute to this section just contact me by mail')); ?> <b><a style="text-decoration:underline" href="mailto:benjamin@cybercorp.fr">Benjamin A.</a></b></p>
    <section>
        <h2><?php p($l->t('Choosing a billing mode')); ?></h2>
        <h3><?php p($l->t('France')); ?></h3>
        <p><?php p($l->t('Choose France for French VAT and Factur-X. For transactions covered by the French mandate, transmission requires an approved platform.')); ?></p>
        <a href="https://www.impots.gouv.fr/facturation-electronique-et-plateformes-agreees">DGFiP</a>
        <h3><?php p($l->t('Canada — Québec')); ?></h3>
        <p><?php p($l->t('Choose Canada for ordinary Québec invoices. Select the applicable GST and QST on each sale and enter your registration numbers in the two legal information fields. Restaurants and taxis subject to mandatory billing require a certified sales recording system.')); ?></p>
        <a href="https://www.revenuquebec.ca/fr/entreprises/taxes/tpstvh-et-tvq/perception-de-la-tps-et-de-la-tvq/preparation-des-factures/">Revenu Québec</a>
    </section>
    <hr/>
    <ul style="margin-left:30px;">
        <li>🇫🇷 <a href="<?php echo $_['url']['france']; ?>" title="Cliquer ici pour voir la notice" style="font-size:20px;">France</a> par <b>Timo RAINIO</b> Avocat <a title="Droit des affaires et de l’entreprise – Droit du travail – Droit du numérique. Vous pouvez retrouver nos domaines d’intervention sur notre site internet" style="text-decoration:underline" href="https://www.avocat-rainio.com">Cabinet d’Avocats Rainio</a> - mise à jour 16 mai 2022</li>
    </ul>
</div>
