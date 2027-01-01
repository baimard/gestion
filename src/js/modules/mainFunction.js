import { plainText } from './text.js';
import { preferences, remember } from './tablePreferences.js';
import { showSuccess } from "@nextcloud/dialogs";
import { translate as t } from '@nextcloud/l10n'
import { configuration, getStats, isconfig, updateEditable } from "./ajaxRequest.js";
import { generateUrl } from "@nextcloud/router";
export var baseUrl = generateUrl('/apps/gestion');
export var cur = new Intl.NumberFormat('en', {style: 'currency', currency: 'EUR'});
export var unitCurrency = cur;
export var quantityFormat = new Intl.NumberFormat('en', {maximumFractionDigits: 6});
export const defaultCurrencyCode = 'EUR';
export const defaultCurrencyLocale = 'en-EN';

/**
 * Parse configuration responses that can be returned either as an array,
 * a JSON-encoded array, or a JSON-encoded string containing the array.
 *
 * @param {*} response
 * @return {Array}
 */
export function parseConfigurationResponse(response) {
    try {
        let data = response;

        if (typeof data === 'string') {
            data = JSON.parse(data);
        }

        if (typeof data === 'string') {
            data = JSON.parse(data);
        }

        return Array.isArray(data) ? data : [];
    } catch {
        return [];
    }
}

/**
 * Return a valid ISO 4217 currency code for Intl.NumberFormat.
 *
 * @param {*} currencyCode
 * @return {string}
 */
function normalizeCurrencyCode(currencyCode) {
    if (typeof currencyCode !== 'string' || currencyCode.trim() === '') {
        return defaultCurrencyCode;
    }

    return currencyCode.trim().toUpperCase();
}

// Keep sort and filter values alongside the display columns. DataTables can
// request them before a row is mounted, including on subsequent pages.
export function tableRow(display, values) {
    return { ...display, values: values.map(value => typeof value === 'string' ? plainText(value).trim() : value) };
}

function editedValue(element) {
    if (element.hasAttribute('data-raw-value')) {
        return {sort: Number(element.dataset.rawValue), filter: element.textContent};
    }
    if (element.matches('input[type=date]')) return element.value;
    if (element.matches('select')) return element.selectedOptions[0]?.textContent || '';
    if (element.hasAttribute('aria-pressed')) return Number(element.getAttribute('aria-pressed') === 'true');
    return element.textContent.trim();
}

export function refreshTableCell(element) {
    const cell = element.closest('table.tabledt td');
    if (!cell) return;
    if (element.matches('input[type=date]')) element.defaultValue = element.value;
    if (element.matches('select')) {
        for (const option of element.options) option.defaultSelected = option.selected;
    }
    cell.dispatchEvent(new CustomEvent('gestion-cell-saved', {bubbles: true, detail: editedValue(element)}));
}

export var optionDatatable = {
    autoWidth: false,
    stateSave: true,
    stateDuration: 0,
    stateSaveCallback(settings, state) {
        remember(settings.sTableId, {order: state.order, search: state.search.search, length: state.length});
    },
    stateLoadCallback(settings) {
        const saved = preferences(settings.sTableId);
        if (!saved.order) return null;
        return {time: Date.now(), order: saved.order, start: 0, length: saved.length || 100, search: {search: saved.search || ''}};
    },
    columnDefs: [
        {targets: -1, orderable: false, searchable: false},
        {targets: '_all', render(html, type, row, meta) {
            if (type === 'display') return html;
            const field = row.values[meta.col] ?? '';
            const value = typeof field === 'object' ? (type === 'filter' ? field.filter : field.sort) : field;
            // DataTables decodes filter text in an HTML element before searching.
            return type === 'filter' && typeof value === 'string'
                ? value.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;') : value;
        }},
    ],
    initComplete(settings) {
        const table = settings.nTable;
        const api = this.api();
        table.addEventListener('gestion-cell-saved', event => {
            const cell = api.cell(event.target);
            const {row, column} = cell.index();
            api.row(row).data().values[column] = event.detail;
            cell.invalidate('dom');
        });
        const hints = [...table.tHead.querySelectorAll('th[title]')];
        if (!hints.length) return;
        const help = document.createElement('button');
        help.type = 'button';
        help.className = 'gestion-column-help';
        help.textContent = t('gestion', 'Help');
        help.setAttribute('aria-haspopup', 'dialog');
        const dialog = document.createElement('dialog');
        dialog.className = 'gestion-column-guide';
        const bar = document.createElement('header');
        const title = document.createElement('h2');
        title.id = table.id + '-column-guide-title';
        const tableLabels = {client: t('gestion', 'Customers'), produit: t('gestion', 'Products'), devis: t('gestion', 'Quotes'), facture: t('gestion', 'Invoices')};
        title.textContent = [help.textContent, tableLabels[table.id]].filter(Boolean).join(' · ');
        dialog.setAttribute('aria-labelledby', title.id);
        const close = document.createElement('button');
        close.type = 'button';
        close.textContent = t('gestion', 'Close');
        close.addEventListener('click', () => dialog.close());
        bar.append(title, close);
        const list = document.createElement('dl');
        for (const header of hints) {
            const term = document.createElement('dt');
            term.textContent = header.querySelector('.dt-column-title')?.textContent || header.textContent;
            const description = document.createElement('dd');
            description.textContent = header.title;
            const entry = document.createElement('div');
            entry.append(term, description);
            list.append(entry);
            header.removeAttribute('title');
        }
        dialog.append(bar, list);
        help.addEventListener('click', () => dialog.showModal());
        dialog.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                dialog.close();
            }
        });
        dialog.addEventListener('close', () => help.focus());
        table.closest('#contentTable').querySelector('.gestion-table-help-actions').append(help);
        table.closest('.dt-container').before(dialog);
    },
    drawCallback(settings) {
        configureDT(settings.nTable);
    },
    lengthMenu: [[100, 300, 500, -1], [100, 300, 500, t('gestion', 'All')]],
    language: {
        "search": t('gestion', 'Search'),
        "emptyTable": t('gestion', 'No data available in table'),
        "info": t('gestion', 'Showing {start} to {end} of {total} entries', { start: '_START_', end: '_END_', total: '_TOTAL_' }),
        "infoEmpty": t('gestion', 'Showing 0 to 0 of 0 entries'),
        "loadingRecords": t('gestion', 'Loading records …'),
        "processing": t('gestion', 'Processing …'),
        "infoFiltered": t('gestion', '{max} entries filtered', { max: '_MAX_' }),
        "lengthMenu": t('gestion', 'Show {menu} entries', { menu: '_MENU_' }),
        "zeroRecords": t('gestion', 'No corresponding entry'),
        "paginate": {
            "first": t('gestion', 'First'),
            "last": t('gestion', 'Last'),
            "next": t('gestion', 'Next'),
            "previous": t('gestion', 'Previous'),
        }
    }
 }

/**
 * 
 * @param {*} checkConfig 
 */
export function globalConfiguration(checkConfig=true){
    getStats();
    
    if(checkConfig){
        isconfig();
    }

    configuration(response => {
        const settings = parseConfigurationResponse(response);
        getCurrency(settings);
        const folder = document.getElementById('theFolder');
        if (folder) folder.value = settings[0]?.path || '';
    });
}

/**
 * 
 */
function configureDT(table) {
    table.querySelectorAll('.editable').forEach(element => {
        element.setAttribute('title', t('gestion', 'Editable (Click to change)'));
        const cell = element.closest('td');
        const heading = cell?.closest('table')?.tHead?.rows[0]?.cells[cell.cellIndex];
        if (heading) element.dataset.placeholder = heading.textContent.trim();
    });
}

/**
 * Success message
 */
export function showDone() {
    showSuccess(t('gestion', 'Added!'));
}

/**
 * 
 * @param {*} DT 
 * @param {*} response 
 * @param {*} cls 
 */
export function LoadDT(DT, response, cls) {
    DT.clear();
    JSON.parse(response).forEach(myresp => {
        let c = new cls(myresp);
        DT.row.add(c.getDTRow());
    });
    DT.columns.adjust(optionDatatable).draw(true);
}

/**
 * 
 * @param {*} response 
 */
export function getCurrency(response) {
    const myresp = parseConfigurationResponse(response)[0] || {};
    const locale = myresp.format || defaultCurrencyLocale;
    const currency = normalizeCurrencyCode(myresp.devise);

    try {
        cur = new Intl.NumberFormat(locale, { style: 'currency', currency: currency, minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const precision = Math.max(0, Math.min(6, Number(myresp.price_decimals ?? 2)));
        unitCurrency = new Intl.NumberFormat(locale, { style: 'currency', currency, minimumFractionDigits: precision, maximumFractionDigits: precision });
        quantityFormat = new Intl.NumberFormat(locale, { maximumFractionDigits: Math.max(0, Math.min(6, Number(myresp.quantity_decimals ?? 2))) });
    } catch {
        cur = new Intl.NumberFormat(defaultCurrencyLocale, { style: 'currency', currency: defaultCurrencyCode, minimumFractionDigits: 2 });
    }
}

/**
 * //@
 * @param {*} response 
 * 
 */
/**
 * Format number if it's monetary
 * @param {*} el 
 * @param {*} format_number 
 */
export function updateNumerical(el, format_number=true){
    el.innerText=el.innerText.replace(',', '.').replace(/[^0-9.-]+/g,"")
    updateEditable(el);
    if (
        ["quantite", "discount"].includes(el.dataset.column)) {
        return;
    }
    if(format_number){
        el.innerText=unitCurrency.format(el.innerText)
    }
}
