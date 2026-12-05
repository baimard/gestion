import { preferences, remember } from './tablePreferences.js';

const collator = new Intl.Collator(document.documentElement.lang || undefined, {numeric: true, sensitivity: 'base'});

export function compareValues(x, y) {
    if (x !== '' && y !== '' && Number.isFinite(Number(x)) && Number.isFinite(Number(y))) return Number(x) - Number(y);
    return collator.compare(x, y);
}

const documentViews = new WeakMap();

function originalRows(table) {
    return [...table.tBodies[0].rows].sort((a, b) => Number(a.dataset.documentPosition) - Number(b.dataset.documentPosition));
}

// A PDF always follows the document order saved by its author.
export function preparePrintTables(root) {
    for (const table of root.querySelectorAll('[data-document-sort]')) {
        table.tBodies[0].append(...originalRows(table));
        for (const button of table.querySelectorAll('.gestion-sort-button')) button.replaceWith(button.textContent);
    }
}

window.addEventListener('beforeprint', () => {
    for (const table of document.querySelectorAll('[data-document-sort]')) table.tBodies[0].append(...originalRows(table));
});
window.addEventListener('afterprint', () => {
    for (const table of document.querySelectorAll('[data-document-sort]')) documentViews.get(table)?.();
});

// Attach controls to a data table without replacing its interactive cells.
export function sortTable(table, name, excluded = [], onOrder) {
    if (!table?.tHead || !table.tBodies[0]) return;
    const headings = [...table.tHead.rows[0].cells];
    const documentView = table.hasAttribute('data-document-sort');
    if (documentView) [...table.tBodies[0].rows].forEach((row, i) => { row.dataset.documentPosition = String(i); });
    const apply = order => {
        headings.forEach(header => header.removeAttribute('aria-sort'));
        const [column, direction] = order?.[0] || [];
        if (documentView) {
            table.tBodies[0].append(...originalRows(table));
            for (const handle of table.querySelectorAll('.product-drag-handle')) {
                handle.disabled = Boolean(headings[column]);
                handle.draggable = !handle.disabled;
            }
        }
        if (!headings[column] || excluded.includes(column)) return;
        headings[column].setAttribute('aria-sort', direction === 'asc' ? 'ascending' : 'descending');
        if (onOrder) return;
        const body = table.tBodies[0];
        const value = row => row.cells[column]?.dataset.sortValue ?? row.cells[column]?.textContent.trim() ?? '';
        const rows = [...body.rows];
        const compare = (a, b) => {
            const x = value(a), y = value(b);
            const delta = compareValues(x, y);
            return direction === 'asc' ? delta : -delta;
        };
        // A section heading spans the line columns. Keep its products together.
        let group = [];
        for (const row of rows) {
            if (documentView && [...row.cells].some(cell => cell.colSpan > 1)) {
                body.append(...group.sort(compare), row);
                group = [];
            } else group.push(row);
        }
        body.append(...group.sort(compare));
    };
    headings.forEach((header, column) => {
        if (excluded.includes(column) || header.querySelector('.gestion-sort-button')) return;
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'gestion-sort-button';
        button.textContent = header.textContent.trim();
        if (documentView) button.title = t('gestion', 'Sort the screen view. Click a third time to restore document order.');
        header.replaceChildren(button);
        button.addEventListener('click', () => {
            const direction = header.getAttribute('aria-sort');
            const order = direction === 'descending' && (documentView || onOrder) ? [] : [[column, direction === 'ascending' ? 'desc' : 'asc']];
            apply(order);
            remember(name, {order});
            onOrder?.();
        });
    });
    if (documentView) documentViews.set(table, () => apply(preferences(name).order));
    apply(preferences(name).order);
}
