<?php $canadian = ($_['documentMode'] ?? '') === 'canada'; ?>
<div class="table-section-title"><?php p($l->t($canadian ? 'Tax breakdown' : 'VAT price per percentage')); ?></div>
<div class="div-prix"><table id="totaldevis" class="table-prix"><thead><tr><th class="text-center"><?php p($l->t('Number of products')); ?></th><th class="text-center"><?php p($l->t($canadian ? 'Subtotal' : 'Total without VAT')); ?></th><th class="text-center"><?php p($l->t($canadian ? 'Tax' : 'VAT Rate')); ?></th><th class="text-center"><?php p($l->t($canadian ? 'Taxes' : 'Total VAT')); ?></th><?php if (!$canadian): ?><th class="text-center"><?php p($l->t($canadian ? 'Total with taxes' : 'Total including VAT')); ?></th><?php endif; ?></tr></thead><tbody>
            <?php if (isset($_['printRows'])) print_unescaped($this->inc('content/document_blocks/print_rows', [
                'rows' => $_['printRows']['vat_totals'], 'productRows' => false,
            ])); ?>
        </tbody></table></div>
