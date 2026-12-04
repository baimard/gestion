<?php if ($_['selected'] === 'legacy'): ?><option value="legacy" selected disabled><?php p($l->t('Version 3 settings')); ?></option><?php endif; ?>
<?php foreach (['global' => $l->t('Global'), 'france' => $l->t('France'), 'canada' => $l->t('Canada — Québec')] as $value => $label): ?>
    <option value="<?php p($value); ?>" <?php if ($value === $_['selected']) echo 'selected'; ?>><?php p($label); ?></option>
<?php endforeach; ?>
