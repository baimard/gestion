import { translate as t } from '@nextcloud/l10n';
import { generateUrl } from '@nextcloud/router';
import { csrfHeaders } from './csrf.js';

async function save(path, data) {
    const response = await fetch(generateUrl('/apps/gestion' + path), {
        method: 'POST', headers: csrfHeaders({ 'Content-Type': 'application/json' }), body: JSON.stringify(data),
    });
    const result = await response.json();
    if (!response.ok) {
        const messages = {
            'This tax is still used by a product or quote.': t('gestion', 'This tax is still used by a product or quote.'),
            'A tax with this name already exists.': t('gestion', 'A tax with this name already exists.'),
        };
        throw new Error(messages[result.message] || t('gestion', 'Unable to save this change.'));
    }
    return result;
}

export function initializeTaxEditor() {
    const form = document.getElementById('company-tax-editor');
    if (!form) return;
    const { tax, taxName, rate } = form.elements;
    const removeButton = form.querySelector('[data-remove-tax]');
    const status = form.querySelector('output');
    const sync = () => {
        const option = tax.selectedOptions[0];
        taxName.value = option.dataset.name || '';
        rate.value = option.dataset.rate || '';
        removeButton.hidden = !tax.value;
        status.textContent = '';
    };
    tax.addEventListener('change', sync);
    const submit = async remove => {
        const id = tax.value;
        const name = taxName.value.trim();
        const percent = rate.value;
        const controls = [...form.querySelectorAll('input, select, button')];
        controls.forEach(el => { el.disabled = true; });
        try {
            const result = await save('/company/taxes', { company: Number(form.dataset.company), id, name, rate: percent, remove });
            if (remove) {
                tax.selectedOptions[0].remove();
                tax.value = '';
            } else {
                const option = id ? tax.selectedOptions[0] : new Option();
                option.value = result.id;
                option.textContent = name + ' (' + percent + ' %)';
                option.dataset.name = name;
                option.dataset.rate = percent;
                if (!id) tax.add(option);
                tax.value = result.id;
            }
            sync();
            status.textContent = t('gestion', 'Saved');
        } catch (error) { status.textContent = error.message; }
        finally { controls.forEach(el => { el.disabled = false; }); }
    };
    removeButton.addEventListener('click', () => submit(true));
    form.addEventListener('submit', event => { event.preventDefault(); submit(false); });
    sync();
}

export function initializeTaxPicker() {
    const dialog = document.getElementById('custom-tax-picker');
    if (!dialog) return;
    const form = dialog.querySelector('form');
    const checks = [...form.querySelectorAll('input[type=checkbox]')];
    const status = form.querySelector('output');
    let trigger;
    document.addEventListener('click', event => {
        const button = event.target.closest('[data-select-taxes]');
        if (!button) return;
        trigger = button;
        const selected = (button.dataset.taxes || '').split(',');
        for (const check of checks) check.checked = selected.includes(check.value);
        status.textContent = '';
        dialog.showModal();
    });
    form.querySelector('[data-cancel]').addEventListener('click', () => dialog.close());
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('[type=submit]');
        button.disabled = true;
        try {
            await save('/documents/taxes', { company: Number(dialog.dataset.company), table: trigger.dataset.selectTaxes,
                id: Number(trigger.dataset.id), taxes: checks.filter(check => check.checked).map(check => check.value) });
            window.location.reload();
        } catch (error) { status.textContent = error.message; button.disabled = false; }
    });
}
