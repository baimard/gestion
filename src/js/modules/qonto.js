import { compareValues, sortTable } from './sortTable.js';
import { preferences, remember } from './tablePreferences.js';
import { csrfHeaders } from './csrf.js';

// These values are returned by the API. Literal calls keep them discoverable by Transifex.
export function qontoMessage(message) {
    switch (message) {
        case 'Restored invoice: verify delivery in Qonto.': return t('gestion', 'Restored invoice: verify delivery in Qonto.');
        case 'Invoice number already exists in Qonto. Verify it there.': return t('gestion', 'Invoice number already exists in Qonto. Verify it there.');
        case 'Transmission awaiting confirmation': return t('gestion', 'Transmission awaiting confirmation');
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

export async function initializeQontoPage() {
    const panel = document.getElementById('qonto-page');
    if (!panel) return;
    const action = panel.dataset.action;
    const result = panel.querySelector('[data-results]');
    const call = (operation, params) => request(panel.dataset.company, operation, params);
    const suppliers = action === 'suppliers';
    const values = item => suppliers
        ? [item.supplier, item.number, label(item.status), item.network ? t('gestion', 'Received via e-invoicing') : t('gestion', 'Other source')]
        : [item.settled_at?.slice(0, 10), item.label, label(item.side), item.amount, label(item.status)];
    let revision = 0;
    async function list(params, page = 1, allItems = null) {
        const current = ++revision;
        result.textContent = t('gestion', 'Loading records …');
        try {
            const [column, direction] = preferences(action).order?.[0] || [];
            let data;
            if (Number.isInteger(column) && column >= 0 && column < (suppliers ? 4 : 5)) {
                if (!allItems) {
                    allItems = [];
                    let next = 1;
                    while (next) {
                        const part = await call(action, {...params, page: next});
                        if (current !== revision) return;
                        for (const item of part.items) allItems.push(item);
                        if (!part.next) break;
                        if (!Number.isSafeInteger(Number(part.next)) || Number(part.next) <= next) throw new Error(t('gestion', 'Qonto request failed.'));
                        next = Number(part.next);
                    }
                }
                const sorted = allItems.map(item => ({item, key: values(item)[column] ?? ''}));
                sorted.sort((a, b) => compareValues(a.key, b.key) * (direction === 'desc' ? -1 : 1));
                const end = page * 25;
                data = {items: sorted.slice(end - 25, end).map(entry => entry.item), next: end < sorted.length ? page + 1 : null};
            } else {
                data = await call(action, {...params, page});
            }
            if (current !== revision) return;
            render(data, params, page, allItems);
        } catch (error) {
            if (current === revision) result.textContent = error.message;
        }
    }
    function render(data, params, page, allItems) {
        result.replaceChildren();
        if (data.items.length) {
            const headings = suppliers
                ? [t('gestion', 'Supplier'), t('gestion', 'Invoice number'), t('gestion', 'Status'), t('gestion', 'Source'), t('gestion', 'Attachment')]
                : [t('gestion', 'Date'), t('gestion', 'Description'), t('gestion', 'Debit / Credit'), t('gestion', 'Amount'), t('gestion', 'Status')];
            const table = document.createElement('table');
            const header = table.createTHead().insertRow();
            for (const heading of headings) {
                const cell = document.createElement('th');
                cell.scope = 'col';
                cell.textContent = heading;
                header.append(cell);
            }
            const body = table.createTBody();
            for (const item of data.items) {
                const row = body.insertRow();
                const cells = values(item);
                if (!suppliers) cells[3] = [item.amount, item.currency].join(' ');
                for (const value of cells) row.insertCell().textContent = value ?? '';
                if (suppliers) {
                    const cell = row.insertCell();
                    if (item.attachment) button(cell, t('gestion', 'Open attachment'), async () => {
                        const { url } = await call('attachment', { invoice: item.id });
                        window.location.assign(url);
                    }, result);
                }
            }
            result.append(table);
            sortTable(table, action, suppliers ? [4] : [], () => list(params, 1, allItems));
        } else {
            result.textContent = t('gestion', 'No results');
        }
        if (page > 1) button(result, t('gestion', 'Previous'), () => list(params, page - 1, allItems), result);
        if (data.next) button(result, t('gestion', 'Next'), () => list(params, Number(data.next), allItems), result);
    }
    try {
        if (action === 'suppliers') {
            await list({});
            return;
        }
        const form = panel.querySelector('form');
        const month = form.elements.month;
        const account = form.elements.account;
        let rolling = true;
        const setCurrentMonth = () => {
            rolling = true;
            const now = new Date();
            month.value = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
        };
        const refresh = async () => {
            if (!form.reportValidity()) return;
            await remember(action, {account: account.value, month: rolling ? 'current' : month.value});
            const [year, selected] = month.value.split('-').map(Number);
            const end = new Date(year, selected, 0).getDate();
            try {
                await list({ account: account.value, from: month.value + '-01', to: month.value + '-' + end });
            } catch (error) { result.textContent = error.message; }
        };
        setCurrentMonth();
        const saved = preferences(action);
        if (saved.month && saved.month !== 'current') { month.value = saved.month; rolling = false; }
        month.addEventListener('input', () => { rolling = false; });
        form.onsubmit = event => { event.preventDefault(); refresh(); };
        form.querySelector('[data-current-month]').onclick = () => { setCurrentMonth(); refresh(); };
        const accounts = await call('accounts');
        for (const row of accounts) account.add(new Option(row.name, row.id));
        if (accounts.some(row => row.id === saved.account)) account.value = saved.account;
        if (accounts.length) await refresh();
        else result.textContent = t('gestion', 'No results');
    } catch (error) { result.textContent = error.message; }
}
