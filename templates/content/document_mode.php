<span class="gestion-status"><?php
    p(match ($_['documentMode'] ?? 'global') {
        'france' => $l->t('France'),
        'canada' => $l->t('Canada — Québec'),
        'legacy' => $l->t('Version 3 settings'),
        default => $l->t('Global'),
    });
?></span>
