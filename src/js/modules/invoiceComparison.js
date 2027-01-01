import { request, qontoMessage } from './qonto.js';
import { preferences, remember } from './tablePreferences.js';
import { sortTable } from './sortTable.js';

function reasonLabel(reason, received) {
    switch (reason) {
        case 'match': return t('gestion', 'Matches');
        case 'networkOnly': return received ? t('gestion', 'Network only') : t('gestion', 'Missing in Gestion');
        case 'referenceOnly': return received ? t('gestion', 'Other source only') : t('gestion', 'Gestion only');
        case 'unconfirmed': return t('gestion', 'No confirmed transmission');
        case 'duplicate': return t('gestion', 'Possible duplicate');
        case 'canceled': return t('gestion', 'Canceled');
        case 'amount': return t('gestion', 'Different amount');
        case 'date': return t('gestion', 'Different issue date');
        case 'number': return t('gestion', 'Different invoice number');
        case 'currency': return t('gestion', 'Different currency');
        case 'customer': return t('gestion', 'Check customer');
        default: return qontoMessage(reason);
    }
}

function createTable(container, title, first, last) {
    const scroll = document.createElement('div');
    scroll.className = 'gestion-statistics-scroll';
    const table = document.createElement('table');
    table.setAttribute('aria-label', title);
    const header = table.createTHead().insertRow();
    for (const label of [first, t('gestion', 'Electronic'), t('gestion', 'Reference total'), t('gestion', 'Difference'), last]) {
        const th = document.createElement('th');
        th.scope = 'col';
        th.textContent = label;
        header.append(th);
    }
    table.createTBody();
    scroll.append(table);
    container.replaceChildren(scroll);
    return table;
}

function insertRow(table, label, subtitle, amounts, formatter, invoice) {
    const row = table.tBodies[0].insertRow();
    const cell = row.insertCell();
    const name = document.createElement(invoice ? 'a' : 'strong');
    if (invoice) name.href = OC.generateUrl('/apps/gestion/facture/' + Number(invoice) + '/show');
    name.textContent = label || '—';
    const caption = document.createElement('small');
    caption.textContent = subtitle;
    cell.append(name, caption);
    for (const cents of [amounts.networkCents, amounts.referenceCents, amounts.differenceCents]) {
        const amount = row.insertCell();
        amount.dataset.sortValue = cents ?? '';
        amount.textContent = cents === null ? '—' : formatter.format(cents / 100);
    }
    const last = row.insertCell();
    [...row.cells].forEach((td, i) => { td.dataset.label = table.tHead.rows[0].cells[i].textContent; });
    return last;
}

function showGroup(details, group, title, formatter) {
    const heading = details.querySelector('h3');
    const filter = details.querySelector('input');
    const content = details.querySelector('[data-details]');
    heading.textContent = title;
    filter.checked = group.rows.some(row => row.reason !== 'match');
    const render = () => {
        const rows = group.rows.filter(row => !filter.checked || row.reason !== 'match');
        if (!rows.length) {
            content.textContent = t('gestion', 'No differences found.');
            return;
        }
        const table = createTable(content, title, t('gestion', 'Invoice number'), t('gestion', 'Result'));
        for (const row of rows) {
            const dates = [...new Set([row.networkDate, row.referenceDate].filter(Boolean))]
                .map(date => new Date(date + 'T00:00:00').toLocaleDateString(document.documentElement.lang || undefined));
            const subtitle = [row.party, ...dates].filter(Boolean).join(' · ');
            const result = insertRow(table, row.number, subtitle, row, formatter, row.invoice);
            result.textContent = reasonLabel(row.reason, group.flow === 'received');
            if (row.reason === 'number' || row.reason === 'customer') {
                const alternate = document.createElement('small');
                alternate.textContent = ['Qonto', row.reason === 'number' ? row.networkNumber : row.networkParty].join(' · ');
                result.append(alternate);
            }
        }
        sortTable(table, 'invoiceDifferences');
    };
    filter.onchange = render;
    render();
    details.hidden = false;
    heading.focus();
}

function showSummary(panel, groups) {
    const summary = panel.querySelector('[data-summary]');
    const details = panel.querySelector('#invoice-differences');
    const table = createTable(summary, panel.querySelector('h2').textContent, t('gestion', 'Invoices'), t('gestion', 'Details'));
    for (const group of groups) {
        const received = group.flow === 'received';
        const title = (received ? t('gestion', 'Expenses') : t('gestion', 'Sales')) + ' · ' + group.currency;
        const reference = received ? t('gestion', 'Other supplier invoices in Qonto') : t('gestion', 'Finalized France invoices in Gestion');
        const formatter = new Intl.NumberFormat(document.documentElement.lang || undefined, {
            style: 'currency', currency: group.currency, minimumFractionDigits: 2, maximumFractionDigits: 2,
        });
        const cell = insertRow(table, title, reference, group, formatter);
        if (!received) {
            const unmatched = group.rows.filter(row => row.networkCents === null && row.reason !== 'currency');
            if (unmatched.length) {
                const note = document.createElement('small');
                const amount = unmatched.reduce((sum, row) => sum + row.referenceCents, 0);
                note.textContent = t('gestion', 'Without an electronic match') + ' · ' + formatter.format(amount / 100);
                cell.parentElement.cells[0].append(note);
            }
        }
        const count = group.rows.filter(row => row.reason !== 'match').length;
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = count ? t('gestion', 'To review') + ' (' + count + ')' : t('gestion', 'Details');
        button.setAttribute('aria-label', title + ' · ' + button.textContent);
        button.setAttribute('aria-controls', details.id);
        button.onclick = () => showGroup(details, group, title, formatter);
        cell.append(button);
    }
    sortTable(table, 'invoiceComparison', [4]);
    summary.hidden = false;
}

export function initializeInvoiceComparison() {
    const panel = document.getElementById('invoice-comparison');
    if (!panel) return;
    const form = panel.querySelector('form');
    const month = form.elements.month;
    const submit = form.querySelector('button');
    const status = panel.querySelector('[role=status]');
    const now = new Date();
    const current = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
    const saved = preferences('invoiceComparison').month;
    month.value = saved && saved !== 'current' ? saved : current;
    // Loading both histories can take several pages. Only request them on explicit comparison.
    const clear = () => {
        panel.querySelector('[data-summary]').hidden = true;
        panel.querySelector('#invoice-differences').hidden = true;
        status.hidden = true;
    };
    month.oninput = clear;
    form.onsubmit = async event => {
        event.preventDefault();
        if (submit.disabled) return;
        clear();
        month.disabled = submit.disabled = true;
        status.hidden = false;
        status.textContent = t('gestion', 'Loading statistics…');
        remember('invoiceComparison', {month: month.value === current ? 'current' : month.value});
        try {
            const {groups, incomplete, undated} = await request(panel.dataset.company, 'comparison', {month: month.value});
            const notes = [];
            if (groups.length) showSummary(panel, groups);
            else notes.push(t('gestion', 'No invoices to compare this month.'));
            if (incomplete) notes.push(t('gestion', 'Excluded this month due to missing amounts, currencies or sources') + ' (' + incomplete + ')');
            if (undated) notes.push(t('gestion', 'Excluded from all months due to missing issue dates') + ' (' + undated + ')');
            status.textContent = notes.join(' · ');
            status.hidden = !notes.length;
        } catch (error) {
            status.textContent = error.message || t('gestion', 'Unable to load statistics.');
        } finally {
            month.disabled = submit.disabled = false;
        }
    };
}
