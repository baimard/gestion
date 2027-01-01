import { initializeTabs } from './tabs.js';
import { showMessage, showError } from '@nextcloud/dialogs';
import { fileLink, showBankDetail } from './qontoBankDetail.js';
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
        case 'The invoice link changed. Refresh the transaction.': return t('gestion', 'The invoice link changed. Refresh the transaction.');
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
    unpaid: () => t('gestion', 'Unpaid'), canceled: () => t('gestion', 'Canceled'),
}));
const label = code => statusLabels.has(code) ? statusLabels.get(code)() : code;

export async function request(company, action, params = {}, save = false) {
    const url = OC.generateUrl('/apps/gestion/qonto/' + encodeURIComponent(company) + '/' + action);
    const write = save || action === 'send' || action === 'link';
    const response = await fetch(write ? url : url + '?' + new URLSearchParams(params), {
        method: write ? 'POST' : 'GET', headers: csrfHeaders({ Accept: 'application/json', 'Content-Type': 'application/json' }), cache: 'no-store',
        ...(write ? {body: JSON.stringify(params)} : {}),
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

function eventHistory(events) {
    const history = document.createElement('details');
    history.className = 'qonto-events';
    const title = document.createElement('summary');
    title.textContent = t('gestion', 'Delivery history') + ' (' + events.length + ')';
    const list = document.createElement('ol');
    const names = [
        t('gestion', 'Submitted'), t('gestion', 'Issued by the platform'), t('gestion', 'Received by the platform'), t('gestion', 'Made available'),
        t('gestion', 'Taken over'), t('gestion', 'Approved'), t('gestion', 'Partially approved'), t('gestion', 'In dispute'), t('gestion', 'Suspended'),
        t('gestion', 'Completed'), t('gestion', 'Refused'), t('gestion', 'Payment sent'), t('gestion', 'Collected'), t('gestion', 'Rejected'), t('gestion', 'Endorsed'),
    ];
    for (const event of [...events].sort((a,b) => Date.parse(a.timestamp) - Date.parse(b.timestamp))) {
        const row = document.createElement('li');
        const name = document.createElement('strong');
        name.textContent = names[Number(event.status_code)-200] || event.status_code;
        row.append(name);
        const date = new Date(event.timestamp);
        if (event.timestamp && Number.isFinite(date.getTime())) {
            const time = document.createElement('time');
            time.dateTime = event.timestamp;
            time.textContent = date.toLocaleString();
            row.append(time);
        }
        if (event.reason || event.reason_message) {
            const reason = document.createElement('p');
            reason.textContent = [event.reason, event.reason_message].filter(Boolean).join(' · ');
            row.append(reason);
        }
        list.append(row);
    }
    history.append(title, list);
    return history;
}

function openPaymentLink(company, invoice) {
    const dialog = document.createElement('dialog');
    dialog.className = 'gestion-bank-detail';
    const title = document.createElement('h2');
    title.textContent = t('gestion', 'Qonto payment link');
    dialog.setAttribute('aria-label', title.textContent);
    const header = document.createElement('header');
    header.append(title);
    button(header, t('gestion', 'Close'), () => dialog.close(), header);
    const content = document.createElement('div');
    content.dataset.detail = '';
    const output = document.createElement('output');
    output.setAttribute('aria-live', 'polite');
    output.textContent = t('gestion', 'Loading records …');
    content.append(output);
    dialog.append(header, content);
    document.body.append(dialog);
    dialog.addEventListener('close', () => dialog.remove(), {once: true});
    dialog.showModal();

    request(company, 'payment-link', {invoice}).then(data => {
        if (!dialog.open) return;
        if (data.status === 'requires_import') {
            output.textContent = t('gestion', 'The finalized invoice must first be imported into Qonto through Gestion.');
            return;
        }
        output.textContent = t('gestion', 'Paste the payment link created in Qonto for this invoice.');
        const label = document.createElement('label');
        label.textContent = title.textContent;
        const url = document.createElement('input');
        url.type = 'url';
        url.maxLength = 1024;
        url.value = data.url || '';
        label.append(url);
        content.append(label);
        const actions = document.createElement('div');
        actions.className = 'gestion-card-actions';
        content.append(actions);
        const copyActions = document.createElement('span');
        let saved = data.url;
        const syncCopy = () => { copyActions.hidden = !saved || url.value.trim() !== saved; };
        button(actions, t('gestion', 'Save'), async () => {
            if (!url.reportValidity()) return;
            url.readOnly = true;
            try {
                const result = await request(company, 'payment-link', {invoice, url: url.value}, true);
                saved = result.url;
                url.value = saved || '';
                syncCopy();
                output.textContent = saved ? t('gestion', 'Payment link saved') : t('gestion', 'Payment link removed');
            } finally { url.readOnly = false; }
        }, output);
        button(copyActions, t('gestion', 'Copy link'), async () => {
            url.select();
            await navigator.clipboard.writeText(saved);
            output.textContent = t('gestion', 'Link copied');
        }, output);
        url.addEventListener('input', syncCopy);
        actions.append(copyActions);
        syncCopy();
    }).catch(error => { output.textContent = error.message; });
}

export function bindQontoInvoiceList(table) {
    const company = table?.dataset.qontoCompany;
    if (!company) return;
    const pending = new Set();
    table.addEventListener('click', async event => {
        const payment = event.target.closest('button[data-qonto-payment-link]');
        if (payment) {
            openPaymentLink(company, payment.dataset.qontoPaymentLink);
            return;
        }
        const button = event.target.closest('button[data-send-qonto]');
        if (!button) return;
        const invoice = button.dataset.sendQonto;
        if (pending.has(invoice)) return;
        pending.add(invoice);
        button.disabled = true;
        const menu = button.closest('details');
        menu.open = false;
        menu.querySelector('summary').focus();
        try {
            const data = await request(company, 'send', {invoice});
            showMessage([button.dataset.documentLabel, qontoMessage(data.status)].join(' · '));
        } catch (error) {
            showError([button.dataset.documentLabel, error.message].join(' · '));
        } finally {
            pending.delete(invoice);
            button.disabled = false;
        }
    });
}

export function bindQontoDelivery() {
    const panel = document.getElementById('qonto-delivery');
    if (!panel) return;
    const output = panel.querySelector('output');
    panel.querySelector('[data-qonto-payment-link]')?.addEventListener('click', () =>
        openPaymentLink(panel.dataset.company, panel.dataset.invoice));
    const buttons = panel.querySelectorAll('button[data-action]');
    for (const b of buttons) b.onclick = async () => {
        buttons.forEach(item => { item.disabled = true; });
        try {
            const data = await request(panel.dataset.company, b.dataset.action, { invoice: panel.dataset.invoice });
            const history = panel.closest('.gestion-document-toolbar').querySelector('[data-qonto-history]');
            history.replaceChildren();
            if (data.events?.length) history.append(eventHistory(data.events));
            output.textContent = [qontoMessage(data.status), data.id].filter(Boolean).join(' · ');
        } catch (error) { output.textContent = error.message; }
        finally { buttons.forEach(item => { item.disabled = false; }); }
    };
}

export function initializeQontoPage() {
    const panel = document.getElementById('qonto-page');
    if (!panel) return;
    if (panel.dataset.action !== 'invoices') return initializeQontoList(panel);

    return initializeTabs(panel.querySelector('[role=tablist]'), container => initializeQontoList(panel, container));
}

function invoiceAmount(item) {
    if (!Number.isSafeInteger(item.amountCents) || !/^[A-Z]{3}$/.test(item.currency)) return '—';
    return new Intl.NumberFormat(document.documentElement.lang || undefined, {
        style: 'currency', currency: item.currency, minimumFractionDigits: 2, maximumFractionDigits: 2,
    }).format(item.amountCents / 100);
}

async function initializeQontoList(panel, container = panel) {
    const action = container.dataset.action;
    const result = container.querySelector('[data-results]');
    const call = (operation, params) => request(panel.dataset.company, operation, params);
    const suppliers = action === 'suppliers';
    const invoices = suppliers || action === 'issued';
    const statements = action === 'statements';
    const headings = invoices ? [
        suppliers ? t('gestion', 'Supplier') : t('gestion', 'Customer'),
        t('gestion', 'Invoice number'), t('gestion', 'Status'),
        suppliers ? t('gestion', 'Source') : t('gestion', 'Electronic invoicing'),
        t('gestion', 'Invoice date'), t('gestion', 'Total including VAT'),
        ...(suppliers ? [t('gestion', 'Attachment')] : []),
    ] : statements ? [t('gestion', 'Month'), t('gestion', 'Statement'), t('gestion', 'Download')]
        : [t('gestion', 'Date'), t('gestion', 'Description'), t('gestion', 'Debit / Credit'), t('gestion', 'Amount'), t('gestion', 'Status'), t('gestion', 'Details')];
    const sortable = action === 'issued' ? headings.length : headings.length - 1;
    const values = (item, status) => {
        if (statements) return [item.period, item.name];
        if (invoices) {
            let origin;
            if (suppliers) {
                origin = item.network ? t('gestion', 'Received via e-invoicing') : t('gestion', 'Other source');
                if (item.knownSource === false) origin = t('gestion', 'Unknown source');
            } else {
                origin = item.delivery ? qontoMessage(item.delivery) : t('gestion', 'No confirmed transmission');
            }
            return [suppliers ? item.supplier : item.customer, item.number, label(item.status), origin, item.date, item.amountCents];
        }
        return [(status !== 'all' && item.status === 'completed' ? item.settled_at : item.emitted_at || item.settled_at)?.slice(0, 10), item.label, label(item.side), item.amount, label(item.status)];
    };
    let revision = 0;
    let currentQuery;
    async function list(params, page = 1, allItems = null) {
        const current = ++revision;
        currentQuery = {params, page};
        result.textContent = t('gestion', 'Loading records …');
        try {
            const [column, direction] = preferences(action).order?.[0] || [];
            let data;
            if (Number.isInteger(column) && column >= 0 && column < sortable) {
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
                const sorted = allItems.map(item => ({item, key: values(item, params.status)[column] ?? ''}));
                sorted.sort((a, b) => {
                    if (invoices && (a.key === '' || b.key === '')) return Number(a.key === '') - Number(b.key === '');
                    return compareValues(a.key, b.key) * (direction === 'desc' ? -1 : 1);
                });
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
            const table = document.createElement('table');
            if (invoices) table.setAttribute('aria-labelledby', container.getAttribute('aria-labelledby'));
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
                const cells = values(item, params.status);
                if (action === 'transactions') cells[3] = [item.amount, item.currency].join(' ');
                if (invoices) {
                    const date = new Date(item.date + 'T00:00:00');
                    cells[4] = Number.isFinite(date.getTime()) ? date.toLocaleDateString(document.documentElement.lang || undefined) : '—';
                    cells[5] = invoiceAmount(item);
                    if (item.creditNote) cells[1] = [t('gestion', 'Credit note'), item.number].filter(Boolean).join(' · ');
                }
                cells.forEach((value, i) => {
                    const cell = row.insertCell();
                    cell.textContent = value ?? '';
                    if (invoices) cell.dataset.label = headings[i];
                });
                if (invoices) {
                    if (item.network || item.delivery === 'Transmitted') row.cells[3].className = 'qonto-electronic';
                    if (item.delivery === 'Rejected') row.cells[3].className = 'qonto-rejected';
                }
                if (statements) {
                    const cell = row.insertCell();
                    if (item.url) cell.append(fileLink({url: item.url, name: t('gestion', 'Download PDF')}));
                } else if (action === 'transactions') {
                    const cell = row.insertCell();
                    if (item.invoice) {
                        const linked = document.createElement('a');
                        linked.className = 'qonto-linked-invoice';
                        linked.textContent = item.invoice.num || '#' + item.invoice.id;
                        linked.href = OC.generateUrl('/apps/gestion/facture/' + Number(item.invoice.id) + '/show');
                        cell.append(linked);
                    }
                    button(cell, t('gestion', 'Transaction details'), () => showBankDetail(panel.querySelector('dialog'), item, params.account, call,
                        () => list(currentQuery.params, currentQuery.page)), result);
                } else if (suppliers) {
                    const cell = row.insertCell();
                    if (item.attachment) button(cell, t('gestion', 'Open attachment'), async () => {
                        const { url } = await call('attachment', { invoice: item.id });
                        window.location.assign(url);
                    }, result);
                }
            }
            result.append(table);
            sortTable(table, action, sortable < headings.length ? [sortable] : [], () => list(params, 1, allItems));
        } else {
            result.textContent = t('gestion', 'No results');
        }
        if (page > 1) button(result, t('gestion', 'Previous'), () => list(params, page - 1, allItems), result);
        if (data.next) button(result, t('gestion', 'Next'), () => list(params, Number(data.next), allItems), result);
    }
    try {
        if (invoices) return list({});
        const form = panel.querySelector('#qonto-filters');
        const month = form.elements.month;
        const account = form.elements.account;
        const status = form.elements.status;
        let rolling = true;
        const setCurrentMonth = () => {
            rolling = true;
            const now = new Date();
            month.value = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
        };
        const refresh = async () => {
            if (!form.reportValidity()) return;
            await remember(action, {account: account.value, month: rolling ? 'current' : month.value, ...(status ? {status: status.value} : {})});
            const [year, selected] = month.value.split('-').map(Number);
            const end = new Date(year, selected, 0).getDate();
            try {
                await list(statements ? {account: account.value, month: month.value} :
                    {account: account.value, status: status.value, from: month.value + '-01', to: month.value + '-' + end});
            } catch (error) { result.textContent = error.message; }
        };
        setCurrentMonth();
        const saved = preferences(action);
        if (status && saved.status) status.value = saved.status;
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
