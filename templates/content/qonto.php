<?php
$statements = $_['section'] === 'bankStatements';
$bank = $statements || $_['section'] === 'bankTransactions';
$title = $statements ? $l->t('Bank statements') : ($bank ? $l->t('Bank transactions') : $l->t('Electronic invoicing'));
?>
<main id="contentTable" class="gestion-settings-page">
    <header class="gestion-page-heading"><div class="gestion-heading-title">
        <?php print_unescaped($this->inc('navigation/toggle')); ?>
        <h1><?php p($title); ?></h1>
    </div></header>
    <?php if (!$_['qontoConfigured'] || ($bank && !$_['qontoBankRead'])): ?>
        <p><?php p(!$_['qontoConfigured'] ? $l->t('Configure Qonto for this company to continue.') : $l->t('Bank access disabled.')); ?></p>
        <a href="<?php p($_['url']['config']); ?>"><?php p($l->t('My company')); ?></a>
    <?php else: ?>
        <section class="gestion-card" id="qonto-page" data-company="<?php p($_['CurrentCompany']); ?>" data-action="<?php p($statements ? 'statements' : ($bank ? 'transactions' : 'invoices')); ?>">
            <?php if ($bank): ?>
                <form id="qonto-filters">
                    <label><?php p($l->t('Bank account')); ?> <select required name="account"></select></label>
                    <label><?php p($l->t('Month')); ?> <input required type="month" name="month"></label>
                    <?php if (!$statements): ?>
                        <label><?php p($l->t('Status')); ?> <select name="status">
                            <option value="all"><?php p($l->t('All')); ?></option>
                            <option value="completed" selected><?php p($l->t('Completed')); ?></option>
                            <option value="pending"><?php p($l->t('Pending')); ?></option>
                            <option value="declined"><?php p($l->t('Declined')); ?></option>
                            <option value="reversed"><?php p($l->t('Reversed')); ?></option>
                        </select></label>
                    <?php endif; ?>
                    <button type="button" data-current-month><?php p($l->t('Current month')); ?></button>
                    <button type="submit"><?php p($statements ? $l->t('Show statements') : $l->t('Show transactions')); ?></button>
                </form>
            <?php else: ?>
                <div class="gestion-tabs" role="tablist" aria-label="<?php p($title); ?>">
                    <button type="button" role="tab" id="qonto-received-tab" aria-controls="qonto-received" aria-selected="true"><?php p($l->t('Received invoices')); ?></button>
                    <button type="button" role="tab" id="qonto-issued-tab" aria-controls="qonto-issued" aria-selected="false" tabindex="-1"><?php p($l->t('Issued invoices')); ?></button>
                </div>
                <div role="tabpanel" id="qonto-received" aria-labelledby="qonto-received-tab" data-action="suppliers" tabindex="0">
                    <div data-results aria-live="polite"></div>
                </div>
                <div role="tabpanel" id="qonto-issued" aria-labelledby="qonto-issued-tab" data-action="issued" tabindex="0" hidden>
                    <div class="qonto-issue-actions">
                        <p class="gestion-hint"><?php p($l->t('Open a finalized invoice to send it via Qonto or refresh its delivery status.')); ?></p>
                        <a class="gestion-card-link" href="<?php p($_['url']['facture']); ?>"><?php p($l->t('Invoices')); ?></a>
                    </div>
                    <div data-results aria-live="polite"></div>
                </div>
            <?php endif; ?>
            <?php if ($bank && !$statements): ?>
                <dialog class="gestion-bank-detail" aria-labelledby="gestion-movement-title">
                    <header><h2 id="gestion-movement-title"></h2><form method="dialog"><button><?php p($l->t('Close')); ?></button></form></header>
                    <div data-detail></div>
                    <output aria-live="polite"></output>
                </dialog>
            <?php endif; ?>
            <?php if ($bank): ?><div data-results aria-live="polite"></div><?php endif; ?>
        </section>
    <?php endif; ?>
</main>
