<form id="company-tax-editor" data-company="<?php p($_['CurrentCompany']); ?>">
    <h3><?php p($l->t('Custom taxes')); ?></h3>
    <p><?php p($l->t('These taxes are added to the selected products or quotes. Changes to a rate apply to drafts.')); ?></p>
    <label><?php p($l->t('Company taxes')); ?>
        <select name="tax">
            <option value=""><?php p($l->t('New tax')); ?></option>
            <?php foreach ($_['taxCatalog'] as $id => $tax): ?>
                <option value="<?php p($id); ?>" data-rate="<?php p($tax['rate']); ?>" data-name="<?php p($tax['name']); ?>"><?php p($tax['name'] . ' (' . $tax['rate'] . ' %)'); ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label><?php p($l->t('Tax name')); ?><input name="taxName" maxlength="100" required></label>
    <label><?php p($l->t('Tax rate')); ?> (%)<input name="rate" type="number" min="0" max="9999.999999" step="0.000001" required></label>
    <div><button type="submit" class="primary"><?php p($l->t('Save')); ?></button>
        <button type="button" data-remove-tax hidden><?php p($l->t('Delete')); ?></button></div>
    <output role="status"></output>
</form>
