<?php foreach (['both' => $l->t('GST and QST'), 'gst' => $l->t('GST'), 'qst' => $l->t('QST'), 'zero' => $l->t('Zero-rated'), 'exempt' => $l->t('Exempt')] as $value => $label): ?>
    <option value="<?php p($value); ?>" <?php if ($value === $_['selected']) echo 'selected'; ?>><?php p($label); ?></option>
<?php endforeach; ?>
