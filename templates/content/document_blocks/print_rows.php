<?php foreach ($_['rows'] as $cells): ?>
    <tr>
        <?php foreach ($cells as $index => $value): ?>
            <td<?php if (count($cells) === 1): ?> colspan="9"<?php elseif (!$_['productRows'] || $index >= 3): ?> class="document-amount"<?php endif; ?>><?php p(\OCA\Gestion\Service\StoredText::decode((string)$value)); ?></td>
        <?php endforeach; ?>
    </tr>
<?php endforeach; ?>
