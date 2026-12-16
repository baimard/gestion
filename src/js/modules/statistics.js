/** Aggregate in cents so the annual total equals the twelve displayed amounts. */
export function groupTurnover(rows) {
    const years = new Map();
    for (const row of rows) {
        const year = Number(row.y), month = Number(row.m), total = Number(row.total);
        if (!Number.isInteger(year) || !Number.isInteger(month) || month < 1 || month > 12 || !Number.isFinite(total)) continue;
        if (!years.has(year)) years.set(year, Array(12).fill(0));
        years.get(year)[month - 1] += Math.round(total * 100);
    }
    return [...years].sort(([a], [b]) => b - a).map(([year, cents]) => ({ year, months: cents.map(value => value / 100), total: cents.reduce((sum, value) => sum + value, 0) / 100 }));
}

export function renderTurnover(rows, formatter) {
    const groups = groupTurnover(rows);
    const body = document.querySelector('#Statistical tbody');
    const status = document.getElementById('statistics-status');
    const region = body.closest('.gestion-statistics-scroll');
    body.replaceChildren();
    status.hidden = groups.length > 0;
    region.hidden = groups.length === 0;
    status.textContent = t('gestion', 'No turnover to display yet.');
    for (const group of groups) {
        const row = document.createElement('tr');
        const heading = document.createElement('th');
        heading.scope = 'row';
        heading.textContent = String(group.year);
        row.appendChild(heading);
        for (const amount of [...group.months, group.total]) {
            const cell = document.createElement('td');
            cell.dataset.sortValue = String(amount);
            cell.textContent = formatter.format(amount);
            if (amount === 0) cell.className = 'gestion-zero-amount';
            row.appendChild(cell);
        }
        body.appendChild(row);
    }
}

export function renderMonthlyTaxes(groups, formatter) {
    const status = document.getElementById('tax-status');
    const picker = document.getElementById('tax-month-picker');
    const select = document.getElementById('tax-month');
    const container = document.getElementById('tax-groups');
    const template = document.getElementById('tax-group');
    const locale = formatter.resolvedOptions().locale;
    const monthFormat = new Intl.DateTimeFormat(document.documentElement.lang || locale, { month: 'long', year: 'numeric' });
    const percent = new Intl.NumberFormat(locale, { style: 'percent', maximumFractionDigits: 6 });
    const profiles = { france: t('gestion', 'France'), canada: t('gestion', 'Canada — Québec'), global: t('gestion', 'Global') };
    const labels = {
        VAT: t('gestion', 'VAT'), GST: t('gestion', 'GST'), QST: t('gestion', 'QST'),
        manual: t('gestion', 'Manual tax'),
    };

    function renderGroup(group) {
        const currency = new Intl.NumberFormat(locale, {
            style: 'currency', currency: group.currency, minimumFractionDigits: 2, maximumFractionDigits: 2,
        });
        const content = template.content.cloneNode(true);
        const title = profiles[group.mode] + ' · ' + group.currency;
        content.querySelector('h3').textContent = title;
        content.querySelector('strong').textContent = currency.format(group.totalCents / 100);
        const table = content.querySelector('table');
        table.setAttribute('aria-label', title);
        table.parentElement.hidden = group.taxes.length === 0;
        for (const tax of group.taxes) {
            const row = table.tBodies[0].insertRow();
            const heading = document.createElement('th');
            heading.scope = 'row';
            heading.textContent = (tax.name ?? labels[tax.kind]) + ' ' + percent.format(tax.rate / 100);
            row.appendChild(heading);
            row.insertCell().textContent = currency.format(tax.baseCents / 100);
            row.insertCell().textContent = currency.format(tax.cents / 100);
        }
        return content;
    }

    const months = [...new Set(groups.map(group => group.month))].sort().reverse();
    select.replaceChildren();
    for (const month of months) {
        const label = monthFormat.format(new Date(month + '-01T00:00:00'));
        select.add(new Option(label, month));
    }
    picker.hidden = months.length === 0;
    status.hidden = months.length > 0;
    status.textContent = t('gestion', 'No finalized invoices to display yet.');
    const showMonth = () => container.replaceChildren(...groups.filter(group => group.month === select.value).map(renderGroup));
    select.onchange = showMonth;
    showMonth();
}
