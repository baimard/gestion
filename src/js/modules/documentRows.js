import { translate as t } from '@nextcloud/l10n';
import { taxCodes, taxLabel } from './quebecTaxes.js';
import { plainText } from './text.js';

export function amountCell(row, value, sortValue) {
    const cell = row.insertCell();
    cell.className = 'document-amount';
    if (sortValue !== undefined) cell.dataset.sortValue = sortValue;
    cell.append(value);
    return cell;
}

function addOrderCell(row, readOnly) {
    const cell = row.insertCell();
    cell.className = 'product-order-cell';
    cell.dataset.html2canvasIgnore = '';
    if (readOnly) return;

    const handle = document.createElement('button');
    handle.type = 'button';
    handle.draggable = true;
    handle.className = 'product-drag-handle';
    handle.title = t('gestion', 'Drag to reorder');
    handle.setAttribute('aria-label', handle.title);
    const icon = document.createElement('span');
    icon.className = 'material-symbols';
    icon.textContent = 'drag_indicator';
    handle.append(icon);
    cell.append(handle);
}

function addReference(row, line, readOnly) {
    const cell = row.insertCell();
    if (line.header > 0) {
        row.style.backgroundColor = 'rgb(198, 198, 198)';
        cell.colSpan = 9;
    }
    const container = document.createElement('div');
    cell.append(container);
    const reference = document.createElement('span');
    reference.textContent = plainText(line.reference);
    if (readOnly) {
        container.append(reference);
        return;
    }

    const selector = document.createElement('button');
    selector.type = 'button';
    selector.className = 'product-reference-selector';
    selector.title = t('gestion', 'Click here to change the product');
    selector.dataset.val = line.pid;
    selector.dataset.id = line.pdid;
    selector.append(reference);

    const remove = document.createElement('div');
    remove.className = 'deleteItem material-symbols';
    remove.textContent = 'delete';
    Object.assign(remove.dataset, {
        html2canvasIgnore: '', modifier: 'getProduitsById', id: line.pdid, table: 'produit_devis',
    });
    container.append(selector, remove);
}

function taxSelector(line) {
    const select = document.createElement('select');
    select.dataset.html2canvasIgnore = '';
    select.className = 'quebec-line-tax';
    select.dataset.id = line.pdid;
    select.setAttribute('aria-label', t('gestion', 'Line taxes'));
    for (const code of taxCodes) {
        const selected = code === line.quebec_tax;
        select.append(new Option(plainText(taxLabel(code)), code, selected, selected));
    }
    return select;
}

export function productRow(line, { isInvoice, readOnly, cur, unitCurrency, quantityFormat }, { totalHT, lineGross, taxes, customTaxes }) {
    const row = document.createElement('tr');
    row.dataset.pdid = line.pdid;
    if (!isInvoice) {
        row.className = 'product-quote-row';
        addOrderCell(row, readOnly);
    }
    addReference(row, line, readOnly);
    if (line.header > 0) return row;

    const description = row.insertCell();
    description.className = 'document-description';
    description.textContent = plainText(line.description);

    function field(column, value) {
        const numeric = column !== 'comment';
        const element = document.createElement(column === 'discount' ? 'span' : 'div');
        element.textContent = value;
        Object.assign(element.dataset, { table: 'produit_devis', column, id: line.pdid });
        if (numeric) element.dataset.modifier = 'getProduitsById';
        if (!readOnly) element.className = numeric ? 'editableNumber getProduitsById' : 'editable';
        return element;
    }

    const comment = row.insertCell();
    comment.className = 'document-comment';
    comment.append(field('comment', plainText(line.comment) || '-'));

    const quantity = field('quantite', quantityFormat.format(line.quantite));
    quantity.style.display = 'inline';
    quantity.dataset.rawValue = Number(line.quantite);
    amountCell(row, quantity, quantity.dataset.rawValue);
    amountCell(row, unitCurrency.format(line.prix_unitaire), Number(line.prix_unitaire));
    const discount = Number(line.discount || 0);
    amountCell(row, field('discount', discount), discount).append(' %');
    amountCell(row, cur.format(totalHT), totalHT);

    const taxCell = amountCell(row, taxes[0]);
    for (const label of taxes.slice(1)) taxCell.append(document.createElement('br'), label);
    if (line.tax_detail && !readOnly) taxCell.append(taxSelector(line));
    for (const label of customTaxes) taxCell.append(document.createElement('br'), label);
    amountCell(row, cur.format(lineGross), lineGross);
    return row;
}
