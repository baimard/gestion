import { generateUrl } from '@nextcloud/router';
import { translate as t } from '@nextcloud/l10n';
import { csrfHeaders } from './modules/csrf.js';

document.addEventListener('DOMContentLoaded', () => {
    const section = document.querySelector('.gestion-admin-backup');
    if (!section?.querySelector('form')) return;
    const form = section.querySelector('form');
    const file = form.elements.archive;
    const preview = form.querySelector('[data-global-preview]');
    const status = section.querySelector('[data-global-status]');
    const download = section.querySelector('[data-global-download]');
    const confirm = form.querySelector('[data-global-confirm]');
    async function run(task) {
        const controls = section.querySelectorAll('button, input');
        controls.forEach(control => { control.disabled = true; });
        status.textContent = '';
        try { await task(); }
        catch (error) { status.textContent = error.message; }
        finally { controls.forEach(control => { control.disabled = false; }); }
    }
    const endpoint = name => generateUrl('/apps/gestion/admin/' + name);
    download.addEventListener('click', () => run(async () => {
        const response = await fetch(endpoint('backup'), {method: 'POST', headers: csrfHeaders()});
        if (!response.ok) throw Error(t('gestion', 'Could not download the backup.'));
        const link = document.createElement('a');
        link.href = URL.createObjectURL(await response.blob());
        link.download = response.headers.get('Content-Disposition')?.match(/filename="([^"]+)"/)?.[1] || 'gestion.gestion';
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 10000);
    }));
    async function restore(action) {
        preview.hidden = true;
        const body = new FormData();
        body.append('archive', file.files[0]);
        body.append('action', action);
        const response = await fetch(endpoint('restore'), {method: 'POST', headers: csrfHeaders(), body});
        if (!response.ok) throw Error(t('gestion', 'Restore failed. Check the archive, instance and server upload limit.'));
        const {counts} = await response.json();
        if (action === 'preview') {
            form.querySelector('[data-global-counts]').textContent = t('gestion', '{companies} companies · {quotes} quotes · {invoices} invoices', {
                companies: counts.configuration, quotes: counts.devis, invoices: counts.facture,
            });
            preview.hidden = false;
        } else {
            status.textContent = t('gestion', 'The Gestion database has been restored.');
            form.reset();
        }
    }
    file.addEventListener('change', () => { preview.hidden = true; status.textContent = ''; });
    form.addEventListener('submit', event => { event.preventDefault(); run(() => restore('preview')); });
    confirm.addEventListener('click', () => run(() => restore('restore')));
});
