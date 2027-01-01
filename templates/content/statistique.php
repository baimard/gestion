<div id="contentTable">
    <header class="gestion-page-heading">
        <div class="gestion-heading-title">
            <?php print_unescaped($this->inc('navigation/toggle')); ?>
            <h1 id="statistics-title"><?php p($l->t('Statistics')); ?></h1>
        </div>
    </header>
    <div id="statistics-tabs" class="gestion-tabs" role="tablist" aria-labelledby="statistics-title">
        <button type="button" role="tab" id="turnover-tab" aria-controls="turnover" aria-selected="true"><?php p($l->t('Turnover')); ?></button>
        <button type="button" role="tab" id="monthly-taxes-tab" aria-controls="monthly-taxes" aria-selected="false" tabindex="-1"><?php p($l->t('Taxes collected')); ?></button>
        <?php if ($_['qontoConfigured']): ?>
            <button type="button" role="tab" id="invoice-comparison-tab" aria-controls="invoice-comparison" aria-selected="false" tabindex="-1"><?php p($l->t('Electronic invoices')); ?></button>
        <?php endif; ?>
    </div>
    <section id="turnover" role="tabpanel" class="gestion-card gestion-statistics-card" aria-labelledby="turnover-tab" tabindex="0">
        <div class="gestion-card-heading"><span class="gestion-section-icon material-symbols-outlined" aria-hidden="true">bar_chart</span>
            <h2 id="statistics-heading"><?php p($l->t('Monthly turnover without VAT')); ?></h2>
        </div>
        <p class="gestion-hint" id="statistics-description"><?php p($l->t('Amounts before tax, grouped by payment due month.')); ?></p>
        <p id="statistics-status" class="gestion-statistics-status" role="status"><?php p($l->t('Loading statistics…')); ?></p>
        <div class="gestion-statistics-scroll" role="region" tabindex="0" aria-labelledby="statistics-heading" aria-describedby="statistics-description" hidden>
        <table id="Statistical" aria-labelledby="statistics-heading">
            <thead>
                <tr>
                    <th scope="col"><?php p($l->t('Year'));?></th>
                    <th scope="col"><?php p($l->t('January'));?></th>
                    <th scope="col"><?php p($l->t('February'));?></th>
                    <th scope="col"><?php p($l->t('March'));?></th>
                    <th scope="col"><?php p($l->t('April'));?></th>
                    <th scope="col"><?php p($l->t('May'));?></th>
                    <th scope="col"><?php p($l->t('June'));?></th>
                    <th scope="col"><?php p($l->t('July'));?></th>
                    <th scope="col"><?php p($l->t('August'));?></th>
                    <th scope="col"><?php p($l->t('September'));?></th>
                    <th scope="col"><?php p($l->t('October'));?></th>
                    <th scope="col"><?php p($l->t('November'));?></th>
                    <th scope="col"><?php p($l->t('December'));?></th>
                    <th scope="col"><?php p($l->t('Total'));?></th>
                </tr>
            </thead>
            <tbody>
            </tbody>
        </table>
        </div>
    </section>
    <section id="monthly-taxes" role="tabpanel" class="gestion-card gestion-statistics-card" aria-labelledby="monthly-taxes-tab" tabindex="0" hidden>
        <div class="gestion-tax-header">
            <div class="gestion-card-heading">
                <span class="gestion-section-icon material-symbols-outlined" aria-hidden="true">receipt_long</span>
                <h2 id="tax-heading"><?php p($l->t('Monthly taxes collected')); ?></h2>
            </div>
            <label id="tax-month-picker" hidden>
                <?php p($l->t('Month')); ?>
                <select id="tax-month"></select>
            </label>
        </div>
        <p class="gestion-hint"><?php p($l->t('Finalized invoices by month of issue. These figures exclude deductible taxes and do not track actual payments.')); ?></p>
        <p id="tax-status" class="gestion-statistics-status" role="status"><?php p($l->t('Loading statistics…')); ?></p>
        <div id="tax-groups" aria-live="polite"></div>
        <template id="tax-group">
            <div class="gestion-tax-group">
                <div class="gestion-tax-summary">
                    <h3></h3>
                    <span><?php p($l->t('Total')); ?> <strong></strong></span>
                </div>
                <div class="gestion-statistics-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col"><?php p($l->t('Tax')); ?></th>
                                <th scope="col"><?php p($l->t('Tax base')); ?></th>
                                <th scope="col"><?php p($l->t('Amount')); ?></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </template>
    </section>
    <?php if ($_['qontoConfigured']): ?>
        <?php print_unescaped($this->inc('content/invoiceComparison')); ?>
    <?php endif; ?>
</div>
