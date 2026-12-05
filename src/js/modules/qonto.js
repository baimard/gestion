import { csrfHeaders } from './csrf.js';

const tr = text => t('gestion', text);

const statusLabels = new Map(Object.entries({
    to_review: 'To review', to_pay: 'To pay', to_approve: 'To approve', awaiting_payment: 'Awaiting payment',
    pending: 'Pending', scheduled: 'Scheduled', paid: 'Paid', archived: 'Archived', rejected: 'Rejected',
    discarded: 'Discarded', completed: 'Completed', reversed: 'Reversed', declined: 'Declined',
    credit: 'Credit', debit: 'Debit',
}));
const label = code => statusLabels.has(code) ? tr(statusLabels.get(code)) : code;

async function request(company, action, params = {}) {
    const url = OC.generateUrl('/apps/gestion/qonto/' + encodeURIComponent(company) + '/' + action);
    const response = await fetch(url + '?' + new URLSearchParams(params), {
        method: action === 'send' ? 'POST' : 'GET', headers: csrfHeaders({ Accept: 'application/json' }), cache: 'no-store',
    });
    const data = await response.json();
    if (!response.ok) throw new Error(tr(data.message || 'Qonto request failed.') + ' (HTTP ' + response.status + ')');
    return data;
}

function button(parent, label, handler, output) {
    const b = document.createElement('button');
    b.type = 'button';
    b.textContent = tr(label);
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
            output.textContent = [tr(data.status), data.id].filter(Boolean).join(' · ');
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
                ? [row.supplier, row.number, label(row.status), tr(row.network ? 'Received via e-invoicing' : 'Other source')].join(' · ')
                : [row.settled_at, row.label, label(row.side), row.amount, row.currency, label(row.status)].join(' · ');
            if (row.attachment) button(li, 'Open attachment', async () => {
                const { url } = await call('attachment', { invoice: row.id });
                window.location.assign(url);
            }, result);
            ul.append(li);
        }
        if (!data.items.length) result.append(tr('No results'));
        if (page > 1) button(result, 'Previous', () => list(action, params, page - 1), result);
        if (data.next) button(result, 'Next', () => list(action, params, Number(data.next)), result);
    }
    button(controls, 'Supplier invoices', () => list('suppliers', {}), result);
    if (!config.credentials.bank_read) return;
    button(controls, 'Bank transactions', async () => {
        const accounts = await call('accounts');
        result.replaceChildren();
        const form = document.createElement('div');
        controls.querySelector('[data-bank-form]')?.remove();
        form.dataset.bankForm = '';
        controls.append(form);
        const field = (tag, label) => {
            const wrapper = document.createElement('label');
            wrapper.textContent = tr(label);
            const input = document.createElement(tag);
            wrapper.append(input);
            form.append(wrapper);
            return input;
        };
        const select = field('select', 'Bank account');
        for (const account of accounts) select.add(new Option(account.name, account.id));
        const from = field('input', 'From');
        const to = field('input', 'To');
        from.type = to.type = 'date';
        from.value = to.value = new Date().toISOString().slice(0, 10);
        button(form, 'Show transactions', () => list('transactions', { account: select.value, from: from.value, to: to.value }), result);
    }, result);
}
