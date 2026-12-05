<?php
script('gestion', ['adminSection.app']);
style('gestion', ['style']);
?>
<section class="section gestion-admin-backup" aria-labelledby="gestion-backup-title">
    <h2 id="gestion-backup-title"><?php p($l->t('Gestion database backup')); ?></h2>
    <p><?php p($l->t('Back up every company, including ownership, sharing, document history and connector settings. Nextcloud files are stored separately.')); ?></p>
    <?php if (!function_exists('sodium_crypto_secretstream_xchacha20poly1305_init_push')): ?>
        <p><?php p($l->t('Enable the PHP sodium extension to back up and restore the Gestion database.')); ?></p>
    <?php else: ?>
    <div class="gestion-card">
        <h3><?php p($l->t('Save the database')); ?></h3>
        <p><?php p($l->t('Keep the encrypted archive with your Nextcloud recovery material. Restoring it requires the same instance secret and a compatible Gestion schema.')); ?></p>
        <button type="button" class="primary" data-global-download><?php p($l->t('Download encrypted backup')); ?></button>
    </div>
    <form class="gestion-card" data-global-restore>
        <h3><?php p($l->t('Restore the database')); ?></h3>
        <p><?php p($l->t('Restoring replaces all current Gestion data for every user. Changes made after the backup will be lost. Check any invoices sent to Qonto since the backup before sending them again.')); ?></p>
        <label for="gestion-archive"><?php p($l->t('Encrypted Gestion backup')); ?></label>
        <input id="gestion-archive" name="archive" type="file" accept=".gestion" required>
        <button type="submit"><?php p($l->t('Preview restoration')); ?></button>
        <div data-global-preview hidden>
            <p data-global-counts role="status"></p>
            <button type="button" class="error" data-global-confirm><?php p($l->t('Replace all Gestion data with this backup')); ?></button>
        </div>
    </form>
    <p role="status" data-global-status></p>
    <?php endif; ?>
</section>
