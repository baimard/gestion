<nav data-table-preferences="<?php p(json_encode($_['tablePreferences'] ?? [], JSON_THROW_ON_ERROR)); ?>" data-company="<?php p($_['CurrentCompany'] ?? ''); ?>" data-company-mode="<?php p($_['companyMode'] ?? 'global'); ?>" class="gestion-nav" aria-label="<?php p($l->t('Gestion')); ?>">
    <div class="gestion-mobile-navigation-controls">
        <span>Gestion</span>
        <button type="button" class="gestion-navigation-close" aria-label="<?php p($l->t('Close navigation')); ?>" title="<?php p($l->t('Close navigation')); ?>">
            <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
    </div>

    <div class="gestion-nav-section">
        <label class="gestion-nav-heading" for="CurrentCompany-select"><?php p($l->t('COMPANY')); ?></label>
        <select name="CurrentCompany" id="CurrentCompany-select">
            <?php foreach ($_['CompaniesList'] as $value): ?>
                <option value="<?php p($value['id']); ?>" <?php if ((int)$value['id'] === (int)$_['CurrentCompany']) echo 'selected'; ?>>
                    <?php p('id : ' . $value['id'] . ' - ' . (\OCA\Gestion\Service\StoredText::decode((string)$value['entreprise']) ?: $l->t('New company'))); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <?php
        $sections = [
            [$l->t('Gestion'), [
                ['config', '🏢', $l->t('My company')],
                ['index', '👥', $l->t('Customers'), 'statsclient'],
                ['devis', '📝', $l->t('Quotes'), 'statsdevis'],
                ['facture', '🧾', $l->t('Invoices'), 'statsfacture'],
                ['produit', '📦', $l->t('Products'), 'statsproduit'],
            ]],
            [$l->t('INFORMATION'), [
                ['statistique', '📊', $l->t('Statistics')],
                ['legalnotice', '⚖️', $l->t('Legal notice')],
            ]],
        ];
        if (!empty($_['qontoOwner'])) {
            $sections[] = [$l->t('Bank'), [
                ['electronicInvoices', '📨', $l->t('Electronic invoicing')],
                ['bankTransactions', '🏦', $l->t('Bank transactions')],
                ['bankStatements', '📄', $l->t('Bank statements')],
            ]];
        }
        $sections[] = [$l->t('Help and project'), [
            ['guide', '🧭', $l->t('Guided tour')],
            ['about', 'ℹ️', $l->t('About')],
            ['support', '☕', $l->t('Support the project')],
            ['help', '❓', $l->t('Help')],
            ['releaseNotes', '🗒️', $l->t('Release notes')],
        ]];
    ?>
    <?php foreach ($sections as $index => [$title, $entries]): ?>
        <section class="gestion-nav-section" <?php if ($entries[0][0] === 'electronicInvoices'): ?>data-qonto-menu <?php if (empty($_['qontoConfigured'])) echo 'hidden'; ?><?php endif; ?> aria-labelledby="gestion-group-<?php p($index); ?>">
            <h2 class="gestion-nav-heading" id="gestion-group-<?php p($index); ?>"><?php p($title); ?></h2>
            <ul class="gestion-nav-list">
                <?php foreach ($entries as $entry): ?>
                    <?php [$route, $emoji, $label] = $entry; ?>
                    <li>
                        <?php if (isset($_['url'][$route])): ?>
                            <a data-guide-route="<?php p($route); ?>" class="gestion-nav-link" href="<?php p($_['url'][$route]); ?>" <?php if (in_array($route, ['devis', 'facture'], true)) echo 'data-navigation-descendants'; ?>>
                                <span aria-hidden="true"><?php p($emoji); ?></span><?php p($label); ?>
                                <?php if (isset($entry[3])): ?><span class="gestion-nav-count" id="<?php p($entry[3]); ?>"></span><?php endif; ?>
                            </a>
                        <?php else: ?>
                            <button type="button" class="gestion-nav-link" <?php echo $route === 'guide' ? 'data-start-guide' : 'id="about"'; ?>>
                                <span aria-hidden="true"><?php p($emoji); ?></span><?php p($label); ?>
                            </button>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
    <p class="gestion-version"><?php p($l->t('Gestion version')); ?> <?php p($_['appVersion']); ?></p>
</nav>
<template id="gestion-guide-template">
    <dialog id="gestion-guide" aria-labelledby="guide-title" aria-live="polite">
        <div class="gestion-guide-highlight" aria-hidden="true"></div>
        <h2 id="guide-title" tabindex="-1"></h2>
        <p data-guide-text></p>
        <a class="button" data-guide-open><?php p($l->t('Open this section')); ?></a>
        <button type="button" data-guide-back><?php p($l->t('Back')); ?></button>
        <button type="button" class="primary" data-guide-next><?php p($l->t('Next')); ?></button>
        <button type="button" data-guide-end><?php p($l->t('End tour')); ?></button>
    </dialog>
</template>
