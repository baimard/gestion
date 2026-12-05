export function initializeGuide(closeModal) {
    const template = document.getElementById('gestion-guide-template');
    if (!template || window.self !== window.top) return;
    const guide = template.content.firstElementChild.cloneNode(true);
    const app = document.getElementById('app');
    const canadian = app.querySelector('.gestion-nav')?.dataset.companyMode === 'canada';
    const steps = [
        ['config', t('gestion', 'My company'), t('gestion', 'Create or select your company, check its billing mode and enter your registration numbers in Company details.')],
        ['index', t('gestion', 'Customers'), t('gestion', 'Add the customer who will receive your quote and invoice.')],
        ['produit', t('gestion', 'Products'), t('gestion', 'Set a price and the applicable taxes for each product or service.')],
        ['devis', t('gestion', 'Quotes'), t('gestion', 'Select a customer, add products and review the taxes and total before creating the invoice.')],
        ['facture', t('gestion', 'Invoices'), canadian ? t('gestion', 'Review the GST and QST totals and download the invoice PDF.') : t('gestion', 'Review the invoice and download its PDF. French-mode invoices also offer Factur-X.')],
    ];
    const dismiss = document.querySelector('[data-dismiss-guide]');
    dismiss?.addEventListener('click', () => closeModal(dismiss));
    const storageKey = 'gestion.billingTour.v4';
    let index = 0;
    const nav = app.querySelector('#app-navigation');
    const toggle = app.querySelector('.gestion-navigation-toggle');
    const highlight = guide.querySelector('.gestion-guide-highlight');
    let target, openedNavigation = false, frame;
    function position() {
        if (!guide.open || !target) return;
        const rect = target.getBoundingClientRect();
        Object.assign(highlight.style, {
            left: rect.left + 'px', top: rect.top + 'px',
            width: rect.width + 'px', height: rect.height + 'px',
        });
        // Keep the text on the opposite side of the spotlight on narrow screens.
        guide.classList.toggle('gestion-guide-top', innerWidth < 800 && rect.top > innerHeight / 2);
    }
    function schedulePosition() {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(position);
    }
    function display() {
        const [route, title, text] = steps[index];
        const link = guide.querySelector('[data-guide-open]');
        target = nav.querySelector('[data-guide-route="' + route + '"]');
        link.href = target.href;
        if (!nav.getClientRects().length || toggle?.getAttribute('aria-expanded') === 'false') {
            toggle?.click();
            openedNavigation = true;
        }
        if (!guide.isConnected) app.append(guide);
        target.scrollIntoView({block: 'center', behavior: 'instant'});
        if (!guide.open) guide.showModal();
        position();
        guide.querySelector('h2').textContent = (index + 1) + '/' + steps.length + ' · ' + title;
        guide.querySelector('[data-guide-text]').textContent = text;
        guide.querySelector('[data-guide-next]').hidden = index === steps.length - 1;
        guide.querySelector('[data-guide-back]').hidden = index === 0;
        sessionStorage.setItem(storageKey, String(index));
        guide.querySelector('h2').focus({preventScroll: true});
    }
    for (const trigger of document.querySelectorAll('[data-start-guide]')) {
        trigger.addEventListener('click', async () => {
            const modal = trigger.closest('.modal');
            if (modal) {
                await closeModal(trigger);
                if (modal.style.display !== 'none') return;
            }
            index = 0;
            requestAnimationFrame(display);
        });
    }
    guide.querySelector('[data-guide-next]').addEventListener('click', () => { index++; display(); });
    guide.querySelector('[data-guide-back]').addEventListener('click', () => { index--; display(); });
    guide.querySelector('[data-guide-end]').addEventListener('click', () => guide.close());
    guide.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            guide.close();
        }
    });
    guide.addEventListener('close', () => {
        sessionStorage.removeItem(storageKey);
        guide.remove();
        if (openedNavigation && toggle?.getAttribute('aria-expanded') === 'true') toggle.click();
        openedNavigation = false;
        const trigger = app.querySelector('.gestion-nav [data-start-guide]');
        const focusTarget = trigger.getClientRects().length ? trigger : app.querySelector('.gestion-navigation-toggle');
        focusTarget?.focus({preventScroll: true});
    });
    window.addEventListener('resize', () => { if (guide.open) display(); });
    nav.addEventListener('scroll', schedulePosition, true);
    const saved = sessionStorage.getItem(storageKey);
    if (saved !== null && steps[Number(saved)]) {
        index = Number(saved);
        display();
    }
}
