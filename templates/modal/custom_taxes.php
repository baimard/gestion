<?php if (!empty($_['taxCatalog'])): ?>
<dialog id="custom-tax-picker" data-company="<?php p($_['CurrentCompany']); ?>" aria-labelledby="custom-tax-heading">
    <form>
        <h2 id="custom-tax-heading"><?php p($l->t('Custom taxes')); ?></h2>
        <p><?php p($l->t('Quote taxes apply to every product. A tax selected on both the product and the quote is charged once.')); ?></p>
        <fieldset>
            <legend><?php p($l->t('Applicable taxes')); ?></legend>
            <?php foreach ($_['taxCatalog'] as $id => $tax): ?>
                <label><input type="checkbox" value="<?php p($id); ?>"> <?php p($tax['name'] . ' (' . $tax['rate'] . ' %)'); ?></label>
            <?php endforeach; ?>
        </fieldset>
        <div><button type="button" data-cancel><?php p($l->t('Cancel')); ?></button>
            <button type="submit" class="primary"><?php p($l->t('Save')); ?></button></div>
        <output role="status"></output>
    </form>
</dialog>
<?php endif; ?>
