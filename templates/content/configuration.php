<div id="contentTable" class="gestion-settings-page">
    <header class="gestion-page-heading">
        <div class="gestion-heading-title">
            <?php print_unescaped($this->inc('navigation/toggle')); ?>
            <div><h1><?php p($l->t('My company')); ?></h1>
            <p><?php p($l->t('Manage your company, documents and data in one place.')); ?></p></div>
        </div>
        <div class="gestion-card-actions">
            <button type="button" id="newCompany"><?php p($l->t('Create new company')); ?></button>
        </div>
    </header>
    <dialog class="gestion-workspace-dialog" id="company-create-dialog" aria-labelledby="create-heading">
        <h2 id="create-heading"><?php p($l->t('Create new company')); ?></h2>
        <label><?php p($l->t('Billing mode')); ?>
            <select id="new-company-mode"><?php print_unescaped($this->inc('content/mode_options', ['selected' => 'global'])); ?></select>
        </label>
        <p><?php p($l->t('Global uses manual taxes. France enables Factur-X. Canada supports ordinary Québec invoices.')); ?></p>
        <details><summary><?php p($l->t('Example invoice')); ?></summary>
            <p data-example-mode="global"><?php p($l->t('Subtotal 100.00 · Manual tax 0.00 · Total 100.00')); ?></p>
            <p data-example-mode="france" hidden><?php p($l->t('Subtotal €100.00 · VAT €20.00 · Total €120.00')); ?></p>
            <p data-example-mode="canada" hidden><?php p($l->t('Subtotal $1,000.00 · GST $50.00 · QST $99.75 · Total $1,149.75 CAD')); ?></p>
        </details>
        <button type="button" class="primary" id="confirm-create-company"><?php p($l->t('Create new company')); ?></button>
        <button type="button" id="cancel-create-company"><?php p($l->t('Cancel')); ?></button>
    </dialog>
    <?php if (!empty($_['CurrentCompany'])): ?>
    <div class="gestion-management-grid">
        <section class="gestion-card">
            <div class="gestion-card-heading"><span class="gestion-section-icon material-symbols-outlined" aria-hidden="true">store</span><h2><?php p($l->t('Company details')); ?></h2></div>
            <p><?php p($l->t('Manage your identity, billing information, electronic invoicing and document appearance.')); ?></p>
            <button type="button" class="primary" id="open_configuration_modal"><?php p($l->t('Edit company details')); ?></button>
        </section>
        <section class="gestion-card">
            <h2><?php p($l->t('Billing mode')); ?></h2>
            <p><?php p($l->t('This choice applies to new quotes. Existing quotes and their invoices keep their original tax rules.')); ?></p>
            <label><?php p($l->t('Company mode')); ?>
                <select id="company-mode" <?php if (empty($_['canManageSenderProfiles'])) echo 'disabled'; ?>>
                    <?php print_unescaped($this->inc('content/mode_options', ['selected' => $_['companyMode']])); ?>
                </select>
            </label>
            <?php if ($_['companyMode'] === 'canada'): ?>
                <label><?php p($l->t('Default taxes')); ?><select id="company-default-tax" <?php if (empty($_['canManageSenderProfiles'])) echo 'disabled'; ?>>
                    <?php print_unescaped($this->inc('content/quebec_options', ['selected' => $_['quebecDefault']])); ?>
                </select></label>
            <?php endif; ?>
            <?php if ($_['canManageSenderProfiles']): ?><button type="button" id="apply-billing-mode"><?php p($l->t('Apply mode')); ?></button><?php endif; ?>
            <div class="gestion-card-actions">
                <a class="button gestion-card-link" href="<?php p($_['url']['legalnotice']); ?>"><?php p($l->t('Choosing a billing mode')); ?></a>
            </div>
        </section>
        <section class="gestion-card" aria-labelledby="document-templates-heading">
            <div class="gestion-card-heading">
                <span class="gestion-section-icon material-symbols-outlined" aria-hidden="true">description</span>
                <h2 id="document-templates-heading"><?php p($l->t('Document templates')); ?></h2>
            </div>
            <p><?php p($l->t('Arrange the approved blocks and customize the visual style of quotes and invoices.')); ?></p>
            <div class="gestion-card-actions">
                <a class="button gestion-card-link" href="<?php p($_['url']['templates']); ?>"><?php p($l->t('Open')); ?></a>
            </div>
        </section>
        <section class="gestion-card" aria-labelledby="save-folder-heading">
            <div class="gestion-card-heading">
                <span class="gestion-section-icon material-symbols-outlined" aria-hidden="true">folder</span>
                <h2 id="save-folder-heading"><?php p($l->t('Save folder')); ?></h2>
            </div>
            <div class="gestion-card-actions">
                <input readonly id="theFolder" aria-labelledby="save-folder-heading" data-company="<?php p($_['CurrentCompany']); ?>" placeholder="<?php p($l->t('Please choose a folder')); ?>">
                <button type="button" id="choose-save-folder"><?php p($l->t('Please choose a folder')); ?></button>
            </div>
        </section>
        <?php if ($_['canManageSenderProfiles'] ?? false): ?>
            <?php print_unescaped($this->inc('content/sender_profiles')); ?>
        <?php endif; ?>
        <section class="gestion-card">
            <div class="gestion-card-heading"><span class="gestion-section-icon material-symbols-outlined" aria-hidden="true">person_add</span><h2><?php p($l->t('Access and sharing')); ?></h2></div>
            <p><?php p($l->t('Give another Nextcloud user access to this company.')); ?></p>
            <div class="gestion-card-actions gestion-share-form">
                <label for="emailInput"><?php p($l->t('Email')); ?><input list="search" type="email" id="emailInput" placeholder="<?php p($l->t('Enter email')); ?>"></label>
                <datalist id="search"></datalist>
                <button type="button" id="submitEmail"><?php p($l->t('Add')); ?></button>
            </div>
            <?php $sharedUsers = array_values(array_filter($_['shareUsers'])); ?>
            <div id="shareUsers">
                <?php if ($sharedUsers): ?>
                <table id="shareUsersTable">
                    <thead><tr><th scope="col"><?php p($l->t('User Display Name')); ?></th><th scope="col"><?php p($l->t('Delete')); ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($sharedUsers as $user): ?>
                        <tr><td><?php p($user->getDisplayName()); ?></td><td><button class="deleteShareUser" data-uid="<?php p($user->getUID()); ?>" aria-label="<?php p($l->t('Remove access')); ?>"><?php p($l->t('Remove')); ?></button></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p class="gestion-sharing-empty"><?php p($l->t('This company is not shared with anyone yet.')); ?></p>
                <?php endif; ?>
            </div>
        </section>
        <?php print_unescaped($this->inc('content/backup_tools')); ?>
        <section class="gestion-card" aria-labelledby="precision-heading">
            <div class="gestion-card-heading"><span class="gestion-section-icon material-symbols-outlined" aria-hidden="true">tune</span><h2 id="precision-heading"><?php p($l->t('Number formatting')); ?></h2></div>
            <p><?php p($l->t('Set the display precision for unit prices and quantities. Monetary totals remain rounded to two decimal places. Stored values are preserved.')); ?></p>
            <form id="gestion-precision">
                <label><?php p($l->t('Unit price decimal places')); ?><input name="price_decimals" type="number" min="0" max="6" step="1" required value="2"></label>
                <label><?php p($l->t('Quantity decimal places')); ?><input name="quantity_decimals" type="number" min="0" max="6" step="1" required value="2"></label>
                <button class="primary" type="submit"><?php p($l->t('Save')); ?></button>
            </form>
        </section>
        <section class="gestion-card">
            <div class="gestion-card-heading"><span class="gestion-section-icon material-symbols-outlined" aria-hidden="true">history</span><h2><?php p($l->t('Change history')); ?></h2></div>
            <p><?php p($l->t('Review the latest changes to the current company and its documents.')); ?></p>
            <button type="button" data-open-history><?php p($l->t('View change history')); ?></button>
        </section>
        <section class="gestion-card gestion-danger-card">
            <div class="gestion-card-heading"><span class="gestion-section-icon material-symbols-outlined" aria-hidden="true">delete</span><h2><?php p($l->t('Delete company')); ?></h2></div>
            <p><?php p($l->t('Deletion is permanent. Companies with finalized documents are protected. Download a backup before deleting a company.')); ?></p>
            <button type="button" id="deleteCompany"><?php p($l->t('Delete company')); ?></button>
        </section>
    </div>
    <?php endif; ?>
</div>
