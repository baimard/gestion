<section id="invoice-comparison" class="gestion-card gestion-statistics-card" data-company="<?php p($_['CurrentCompany']); ?>" role="tabpanel" aria-labelledby="invoice-comparison-tab" tabindex="0" hidden>
    <div class="gestion-tax-header">
        <div class="gestion-card-heading">
            <span class="gestion-section-icon material-symbols-outlined" aria-hidden="true">receipt_long</span>
            <h2 id="comparison-heading"><?php p($l->t('Electronic invoices and differences')); ?></h2>
        </div>
        <form>
            <label><?php p($l->t('Month of issue')); ?> <input type="month" name="month" required pattern="[0-9]{4}-(0[1-9]|1[0-2])" placeholder="YYYY-MM"></label>
            <button type="submit" class="primary"><?php p($l->t('Compare invoices')); ?></button>
        </form>
    </div>
    <p class="gestion-hint"><?php p($l->t('Totals include tax and are grouped by currency. The difference is the electronic total minus the reference total.')); ?></p>
    <div class="comparison-explanation">
        <p><strong><?php p($l->t('Expenses')); ?></strong> <?php p($l->t('Compare invoices received on the network with other supplier invoices in Qonto. Credit notes reduce the totals.')); ?></p>
        <p><strong><?php p($l->t('Sales')); ?></strong> <?php p($l->t('Compare confirmed transmissions with all finalized France invoices in Gestion, including those issued outside the network.')); ?></p>
    </div>
    <p role="status" hidden></p>
    <div data-summary hidden></div>
    <div id="invoice-differences" hidden>
        <header class="gestion-tax-header">
            <h3 tabindex="-1"></h3>
            <label><input type="checkbox"> <?php p($l->t('Show differences only')); ?></label>
        </header>
        <div data-details></div>
    </div>
</section>
