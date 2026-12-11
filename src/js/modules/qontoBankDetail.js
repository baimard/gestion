function element(tag, text) {
    const node = document.createElement(tag);
    if (text !== undefined) node.textContent = text;
    return node;
}

function section(content, title) {
    const group = element('section');
    group.append(element('h3', title));
    content.append(group);
    return group;
}

function action(parent, title, handle) {
    const button = element('button', title);
    button.type = 'button';
    button.onclick = handle;
    parent.append(button);
    return button;
}

export function fileLink(file) {
    const link = element('a', file.name || t('gestion', 'Download'));
    link.href = file.url;
    link.target = '_blank';
    link.rel = 'noopener noreferrer';
    return link;
}

export async function showBankDetail(dialog, item, account, call, refresh) {
    dialog.querySelector('h2').textContent = item.label || t('gestion', 'Transaction details');
    const output = dialog.querySelector('output');
    output.textContent = '';
    const content = element('div');
    dialog.querySelector('[data-detail]').replaceChildren(content);
    content.textContent = t('gestion', 'Loading records …');
    dialog.showModal();
    const active = () => content.isConnected && dialog.open;
    const params = {account, movement: item.id};
    try {
        const data = await call('transaction', params);
        if (!active()) return;
        content.replaceChildren();
        content.className = 'qonto-detail-sections';
        const date = item.status === 'completed' ? item.settled_at : item.emitted_at || item.settled_at;
        const amount = [item.amount, item.currency].filter(value => value != null && value !== '').join(' ');
        content.append(element('p', [amount, date?.slice(0, 10)].filter(Boolean).join(' · ')));
        const association = section(content, t('gestion', 'Customer invoice'));
        association.append(element('small', t('gestion', 'Payment status is managed on the invoice.')));
        const expected = Number(data.invoice?.id || 0);
        const save = async invoice => {
            association.inert = true;
            try {
                await call('link', {...params, invoice, expected});
                if (active()) dialog.close();
                await refresh();
            } catch (error) {
                if (active()) output.textContent = error.message;
            } finally { association.inert = false; }
        };
        if (expected) {
            const invoice = element('a', data.invoice.num || '#' + expected);
            invoice.href = OC.generateUrl('/apps/gestion/facture/' + expected + '/show');
            association.append(invoice);
            action(association, t('gestion', 'Unlink invoice'), () => save(0));
        } else {
            if (data.suggestions?.length) {
                const suggestions = section(association, t('gestion', 'Suggested invoices'));
                const select = element('select');
                select.setAttribute('aria-label', t('gestion', 'Suggested invoices'));
                select.add(new Option(t('gestion', 'Select an invoice'), ''));
                for (const invoice of data.suggestions) {
                    const reason = invoice.reference
                        ? t('gestion', 'Matching amount, currency and invoice reference')
                        : t('gestion', 'Matching amount and currency');
                    select.add(new Option([invoice.number || '#' + invoice.id, invoice.customer, reason].filter(Boolean).join(' · '), invoice.id));
                }
                suggestions.append(select);
                const link = action(suggestions, t('gestion', 'Link invoice'), () => save(Number(select.value)));
                link.disabled = true;
                select.onchange = () => { link.disabled = !select.value; };
            }
            const searchForm = element('form');
            searchForm.setAttribute('role', 'search');
            const input = element('input');
            input.type = 'search';
            input.placeholder = t('gestion', 'Invoice number or customer');
            input.setAttribute('aria-label', input.placeholder);
            searchForm.append(input, element('button', t('gestion', 'Search')));
            const choices = element('div');
            choices.className = 'qonto-invoice-choices';
            association.append(searchForm, choices);
            let revision = 0;
            const search = async (term, page = 1) => {
                const current = ++revision;
                choices.textContent = t('gestion', 'Loading records …');
                try {
                    const result = await call('invoices', {search: term, page});
                    if (current !== revision || !active()) return;
                    choices.replaceChildren();
                    if (result.items.length) {
                        const select = element('select');
                        select.setAttribute('aria-label', t('gestion', 'Customer invoice'));
                        select.add(new Option(t('gestion', 'Select an invoice'), ''));
                        for (const row of result.items) select.add(new Option([row.number || '#' + row.id, row.customer].filter(Boolean).join(' · '), row.id));
                        choices.append(select);
                        const link = action(choices, t('gestion', 'Link invoice'), () => save(Number(select.value)));
                        link.disabled = true;
                        select.onchange = () => { link.disabled = !select.value; };
                    } else choices.textContent = t('gestion', 'No results');
                    if (page > 1) action(choices, t('gestion', 'Previous'), () => search(term, page - 1));
                    if (result.next) action(choices, t('gestion', 'Next'), () => search(term, result.next));
                } catch (error) { if (current === revision && active()) choices.textContent = error.message; }
            };
            searchForm.onsubmit = event => { event.preventDefault(); search(input.value.trim()); };
            search('');
        }
        const files = section(content, t('gestion', 'Attachments'));
        for (const file of data.attachments) files.append(fileLink(file));
        if (!data.attachments.length) files.append(element('p', t('gestion', 'No attachments')));
        const vat = section(content, t('gestion', 'VAT details'));
        for (const line of data.vat) {
            const values = [line.rate + '%', line.amount + ' ' + data.currency + ' ' + t('gestion', 'VAT')];
            if (line.amount_excluding_vat != null) values.push(line.amount_excluding_vat + ' ' + data.currency + ' ' + t('gestion', 'excluding VAT'));
            vat.append(element('p', values.join(' · ')));
        }
        if (!data.vat.length) vat.append(element('p', t('gestion', 'No VAT details supplied')));
    } catch (error) { if (active()) content.textContent = error.message; }
}
