import { csrfHeaders } from './csrf.js';

export function readLogo(file) {
    if (file.size > 5 * 1024 * 1024) {
        throw new Error(t('gestion', 'Choose a logo file no larger than 5 MiB.'));
    }
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result.split(',', 2)[1]);
        reader.onerror = () => reject(new Error(t('gestion', 'Unable to read the logo file.')));
        reader.readAsDataURL(file);
    });
}

export function initializeCompanyLogoUpload() {
    const form = document.querySelector('[data-company-logo]');
    if (!form) return;

    const submit = form.querySelector('button[type="submit"]');
    const status = form.querySelector('[role="status"]');
    const remove = form.querySelector('[data-remove-company-logo]');
    const position = form.elements.namedItem('position');
    const file = form.elements.namedItem('logo_file');
    const states = [...form.querySelectorAll('[data-company-logo-state]')];

    function showPosition() {
        for (const state of states) {
            state.hidden = state.dataset.position !== position.value;
            if (!state.hidden) remove.hidden = state.querySelector('img').hidden;
        }
    }

    async function changeLogo(removing) {
        submit.disabled = remove.disabled = position.disabled = file.disabled = true;
        status.textContent = t('gestion', 'Saving…');
        try {
            const change = removing ? { remove: true } : { image: await readLogo(file.files[0]) };
            const response = await fetch(OC.generateUrl('/apps/gestion/company-logo'), {
                method: 'POST',
                headers: csrfHeaders({ 'Content-Type': 'application/json' }),
                body: JSON.stringify({ company: Number(form.dataset.company), position: position.value, ...change }),
            });
            if (!response.ok) {
                const error = await response.json().catch(() => ({}));
                throw new Error(error.message || t('gestion', 'Unable to save the company logo.'));
            }
            const { image } = await response.json();
            const state = states.find(entry => entry.dataset.position === position.value);
            const preview = state.querySelector('img');
            if (image) preview.src = 'data:image/png;base64,' + image;
            else preview.removeAttribute('src');
            preview.hidden = !image;
            state.querySelector('span').textContent = image ? t('gestion', 'Saved') : t('gestion', 'No logo');
            file.value = '';
            showPosition();
            status.textContent = image ? t('gestion', 'Company logo saved.') : t('gestion', 'No logo');
        } catch (error) {
            status.textContent = error.message;
        } finally {
            submit.disabled = remove.disabled = position.disabled = file.disabled = false;
            if (removing && remove.hidden) position.focus();
        }
    }

    position.addEventListener('change', () => {
        file.value = '';
        status.textContent = '';
        showPosition();
    });
    remove.addEventListener('click', () => changeLogo(true));
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (file.files.length) changeLogo(false);
    });
    showPosition();
}
