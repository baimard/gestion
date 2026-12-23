<aside id="gestion-coffee" aria-labelledby="gestion-coffee-title" hidden data-html2canvas-ignore>
    <svg viewBox="0 0 64 64" width="62" height="62" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round">
        <path class="coffee-steam" d="M17 17c5-5-5-6 0-11m10 11c5-5-5-8 0-14m10 14c5-5-5-6 0-11"/>
        <path d="M46 26h6a8 8 0 0 1 0 16h-7M6 57h48"/>
        <clipPath id="gestion-cup"><path d="M8 23h39v11a19.5 19.5 0 0 1-39 0Z"/></clipPath>
        <g clip-path="url(#gestion-cup)">
            <path class="coffee-fill" fill="#c47a40" stroke="none" d="M6 30q10-4 21 0t22 0v26H6Z"/>
            <path fill="white" stroke="none" d="M27 46l-6-6c-4-5 3-9 6-4 3-5 10-1 6 4Z"/>
        </g>
        <path d="M8 23h39v11a19.5 19.5 0 0 1-39 0Z"/>
    </svg>
    <div>
        <h2 id="gestion-coffee-title">
            <span hidden><?php p($l->t('A coffee for Gestion?')); ?></span>
            <span hidden><?php p($l->t('Coffee break?')); ?></span>
        </h2>
        <p><?php p($l->t('Your support helps keep Gestion going.')); ?></p>
    </div>
    <div class="coffee-actions">
        <a class="button primary" href="https://www.buymeacoffee.com/benjaminaimard" target="_blank" rel="noopener noreferrer"><?php p($l->t('Buy a coffee')); ?></a>
        <button type="button" class="coffee-later"><?php p($l->t('Maybe later')); ?></button>
        <button type="button" class="coffee-disable"><?php p($l->t('Do not show again')); ?></button>
    </div>
</aside>
