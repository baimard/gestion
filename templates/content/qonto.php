<?php $bank = $_['section'] === 'bankTransactions'; ?>
<main id="contentTable" class="gestion-settings-page">
    <header class="gestion-page-heading"><div class="gestion-heading-title">
        <?php print_unescaped($this->inc('navigation/toggle')); ?>
        <h1><?php p($bank ? $l->t('Bank transactions') : $l->t('Electronic invoicing')); ?></h1>
    </div></header>
    <?php if (!$_['qontoConfigured'] || ($bank && !$_['qontoBankRead'])): ?>
        <p><?php p(!$_['qontoConfigured'] ? $l->t('Configure Qonto for this company to continue.') : $l->t('Bank access disabled.')); ?></p>
        <a href="<?php p($_['url']['config']); ?>"><?php p($l->t('My company')); ?></a>
    <?php else: ?>
        <?php if (!$bank): ?>
            <section class="gestion-card">
                <h2><?php p($l->t('Customer invoices')); ?></h2>
                <p><?php p($l->t('Open a finalized invoice to send it via Qonto or refresh its delivery status.')); ?></p>
                <a href="<?php p($_['url']['facture']); ?>"><?php p($l->t('Invoices')); ?></a>
            </section>
        <?php endif; ?>
        <section class="gestion-card" id="qonto-page" data-company="<?php p($_['CurrentCompany']); ?>" data-action="<?php p($bank ? 'transactions' : 'suppliers'); ?>">
            <?php if ($bank): ?>
                <form id="qonto-filters">
                    <label><?php p($l->t('Bank account')); ?> <select required name="account"></select></label>
                    <label><?php p($l->t('Month')); ?> <input required type="month" name="month"></label>
                    <button type="button" data-current-month><?php p($l->t('Current month')); ?></button>
                    <button type="submit"><?php p($l->t('Show transactions')); ?></button>
                </form>
            <?php else: ?>
                <h2><?php p($l->t('Supplier invoices')); ?></h2>
            <?php endif; ?>
            <div data-results aria-live="polite"></div>
        </section>
    <?php endif; ?>
</main>
