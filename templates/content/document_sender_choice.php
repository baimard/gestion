<?php
    $table = $_['senderDocumentTable'];
    $invoice = $table === 'facture';
    $document = $_[$table][0];
    $selected = $invoice ? ($document->invoice_sender_profile ?? 'inherit') : ($document->sender_profile ?? '');
?>
<?php if (empty($document->locked) && !empty($_['senderChoices'])): ?>
    <form method="post" class="gestion-sender-choice" data-sender-choice
          data-table="<?php p($table); ?>" data-company="<?php p($_['CurrentCompany']); ?>"
          data-document="<?php p($invoice ? $document->id : $document->devisid); ?>" data-html2canvas-ignore>
        <label><?php p($l->t('Sender profile')); ?>
            <select name="profile">
                <?php if ($invoice): ?>
                    <option value="inherit" <?php if ($selected === 'inherit') echo 'selected'; ?>><?php p($l->t('Use the quote sender profile')); ?></option>
                <?php endif; ?>
                <option value="" <?php if ($selected === '') echo 'selected'; ?>><?php p($l->t('Company defaults')); ?></option>
                <?php foreach ($_['senderChoices'] as $id => $name): ?>
                    <option value="<?php p($id); ?>" <?php if ($selected === $id) echo 'selected'; ?>><?php p($name); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit"><?php p($l->t('Apply')); ?></button>
        <p role="status" data-profile-status></p>
    </form>
<?php endif; ?>
