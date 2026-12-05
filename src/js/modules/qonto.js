import { csrfHeaders } from './csrf.js';

// These values are returned by the API. Literal calls keep them discoverable by Transifex.
export function qontoMessage(message) {
    switch (message) {
        case 'Imported': return t('gestion', 'Imported');
        case 'Awaiting Qonto client': return t('gestion', 'Awaiting Qonto client');
        case 'Accepted for processing': return t('gestion', 'Accepted for processing');
        case 'Transmitted': return t('gestion', 'Transmitted');
        case 'Rejected': return t('gestion', 'Rejected');
        case 'Not imported': return t('gestion', 'Not imported');
        case 'Import awaiting reconciliation': return t('gestion', 'Import awaiting reconciliation');
        case 'Invalid Qonto request.': return t('gestion', 'Invalid Qonto request.');
        case 'Qonto request failed.': return t('gestion', 'Qonto request failed.');
        case 'Company access denied.': return t('gestion', 'Company access denied.');
        case 'A finalized France invoice is required.': return t('gestion', 'A finalized France invoice is required.');
        case 'Bank account access denied.': return t('gestion', 'Bank account access denied.');
        case 'Bank access disabled.': return t('gestion', 'Bank access disabled.');
        case 'Qonto organization changed.': return t('gestion', 'Qonto organization changed.');
        case 'Qonto e-invoicing is disabled.': return t('gestion', 'Qonto e-invoicing is disabled.');
        case 'Recipient unreachable for e-invoicing.': return t('gestion', 'Recipient unreachable for e-invoicing.');
        case 'Attachment unavailable.': return t('gestion', 'Attachment unavailable.');
        case 'Invoice access denied.': return t('gestion', 'Invoice access denied.');
        case 'Invalid Qonto API credentials.': return t('gestion', 'Invalid Qonto API credentials.');
        case 'Enter the organization API key for this login.': return t('gestion', 'Enter the organization API key for this login.');
        case 'Qonto requires the France profile.': return t('gestion', 'Qonto requires the France profile.');
        case 'The selected company changed.': return t('gestion', 'The selected company changed.');
        default: return t('gestion', message);
    }
}

const statusLabels = new Map(Object.entries({
    to_review: () => t('gestion', 'To review'), to_pay: () => t('gestion', 'To pay'), to_approve: () => t('gestion', 'To approve'), awaiting_payment: () => t('gestion', 'Awaiting payment'),
    pending: () => t('gestion', 'Pending'), scheduled: () => t('gestion', 'Scheduled'), paid: () => t('gestion', 'Paid'), archived: () => t('gestion', 'Archived'), rejected: () => t('gestion', 'Rejected'),
    discarded: () => t('gestion', 'Discarded'), completed: () => t('gestion', 'Completed'), reversed: () => t('gestion', 'Reversed'), declined: () => t('gestion', 'Declined'),
    credit: () => t('gestion', 'Credit'), debit: () => t('gestion', 'Debit'),
}));
const label = code => statusLabels.has(code) ? statusLabels.get(code)() : code;

async function request(company, action, params = {}) {
    const url = OC.generateUrl('/apps/gestion/qonto/' + encodeURIComponent(company) + '/' + action);
    const response = await fetch(url + '?' + new URLSearchParams(params), {
        method: action === 'send' ? 'POST' : 'GET', headers: csrfHeaders({ Accept: 'application/json' }), cache: 'no-store',
    });
    const data = await response.json();
    if (!response.ok) throw new Error(qontoMessage(data.message || 'Qonto request failed.') + ' (HTTP ' + response.status + ')');
    return data;
}

function button(parent, label, handler, output) {
    const b = document.createElement('button');
    b.type = 'button';
    b.textContent = label;
    b.onclick = async () => {
        b.disabled = true;
        try { await handler(); }
        catch (error) { output.textContent = error.message; }
        finally { b.disabled = false; }
    };
    parent.append(b);
}

export function bindQontoDelivery() {
    const panel = document.getElementById('qonto-delivery');
    if (!panel) return;
    const output = panel.querySelector('output');
    const buttons = panel.querySelectorAll('button');
    for (const b of buttons) b.onclick = async () => {
        buttons.forEach(item => { item.disabled = true; });
        try {
            const data = await request(panel.dataset.company, b.dataset.action, { invoice: panel.dataset.invoice });
            output.textContent = [qontoMessage(data.status), data.id].filter(Boolean).join(' · ');
        } catch (error) { output.textContent = error.message; }
        finally { buttons.forEach(item => { item.disabled = false; }); }
    };
}

export function renderQontoReads(panel, config) {
    const root = panel.querySelector('#qonto-reads');
    root.replaceChildren();
    if (config.provider !== 'qonto' || !config.configured || !config.canConfigure) return;
    const controls = document.createElement('div');
    const result = document.createElement('div');
    result.setAttribute('aria-live', 'polite');
    root.append(controls, result);
    const call = (action, params) => request(panel.dataset.company, action, params);
    async function list(action, params, page = 1) {
        const data = await call(action, { ...params, page });
        result.replaceChildren();
        const ul = document.createElement('ul');
        result.append(ul);
        for (const row of data.items) {
            const li = document.createElement('li');
            li.textContent = action === 'suppliers'
                ? [row.supplier, row.number, label(row.status), row.network ? t('gestion', 'Received via e-invoicing') : t('gestion', 'Other source')].join(' · ')
                : [row.settled_at, row.label, label(row.side), row.amount, row.currency, label(row.status)].join(' · ');
            if (row.attachment) button(li, t('gestion', 'Open attachment'), async () => {
                const { url } = await call('attachment', { invoice: row.id });
                window.location.assign(url);
            }, result);
            ul.append(li);
        }
        if (!data.items.length) result.append(t('gestion', 'No results'));
        if (page > 1) button(result, t('gestion', 'Previous'), () => list(action, params, page - 1), result);
        if (data.next) button(result, t('gestion', 'Next'), () => list(action, params, Number(data.next)), result);
    }
    button(controls, t('gestion', 'Supplier invoices'), () => list('suppliers', {}), result);
    if (!config.credentials.bank_read) return;
    button(controls, t('gestion', 'Bank transactions'), async () => {
        const accounts = await call('accounts');
        result.replaceChildren();
        const form = document.createElement('div');
        controls.querySelector('[data-bank-form]')?.remove();
        form.dataset.bankForm = '';
        controls.append(form);
        const field = (tag, label) => {
            const wrapper = document.createElement('label');
            wrapper.textContent = label;
            const input = document.createElement(tag);
            wrapper.append(input);
            form.append(wrapper);
            return input;
        };
        const select = field('select', t('gestion', 'Bank account'));
        for (const account of accounts) select.add(new Option(account.name, account.id));
        const from = field('input', t('gestion', 'From'));
        const to = field('input', t('gestion', 'To'));
        from.type = to.type = 'date';
        from.value = to.value = new Date().toISOString().slice(0, 10);
        button(form, t('gestion', 'Show transactions'), () => list('transactions', { account: select.value, from: from.value, to: to.value }), result);
    }, result);
}
