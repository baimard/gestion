<div id="contentTable" class="gestion-project-page">
    <header class="gestion-page-heading">
        <div class="gestion-heading-title">
            <?php print_unescaped($this->inc('navigation/toggle')); ?>
            <h1><?php p($l->t('Help')); ?></h1>
        </div>
    </header>
    <ul class="gestion-help-links">
        <li><a href="https://baimard.github.io/gestion/"><strong><?php p($l->t('Documentation')); ?></strong><span><?php p($l->t('If you need documentation, follow this link')); ?></span></a></li>
        <li><a href="mailto:contact@cybercorp.fr"><strong><?php p($l->t('Contact')); ?></strong><span><?php p($l->t('Others questions?')); ?></span></a></li>
        <li><a href="https://apps.nextcloud.com/apps/gestion"><strong><?php p($l->t('Nextcloud apps')); ?></strong><span><?php p($l->t('Leave me a comment, but only if you like this application :)')); ?></span></a></li>
        <li><a href="https://github.com/baimard/gestion/discussions"><strong><?php p($l->t('Git discussion')); ?></strong><span><?php p($l->t('Want to talk with the community?')); ?></span></a></li>
    </ul>
    <section class="gestion-card">
        <h2><?php p($l->t('Have an issue?')); ?></h2>
        <p><a href="https://github.com/baimard/gestion/issues"><?php p($l->t('Browse existing tickets')); ?></a></p>
        <p><?php p($l->t('When opening a ticket, include your Gestion and Nextcloud versions, the steps to reproduce the problem, and what you expected to happen.')); ?></p>
        <p><a class="button primary" href="https://github.com/baimard/gestion/issues/new?template=bug_report.md"><?php p($l->t('Open a ticket')); ?></a></p>
        <p><?php p($l->t('Reviewing tickets takes time. If you can, a coffee helps the developer set aside time to investigate your report.')); ?> <a href="https://www.buymeacoffee.com/benjaminaimard" target="_blank" rel="noopener noreferrer"><?php p($l->t('Buy a coffee')); ?> <span aria-hidden="true">☕</span></a></p>
    </section>
</div>
