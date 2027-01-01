import { refreshTableCell } from "../../modules/mainFunction.js";
import { updateDB } from "../../modules/ajaxRequest.js";

export function editLinkedRecord(cell, options, includeId = false) {
    if (cell.querySelector('select')) return;
    const previous = cell.textContent;
    const {table, column, id, current} = cell.dataset;
    const select = document.createElement('select');
    select.add(new Option(t('gestion', 'Cancel'), '0'));
    for (const [value, label] of options) {
        const selected = String(value) === current;
        select.add(new Option(label, value, selected, selected));
    }

    select.addEventListener('change', async () => {
        const {value} = select;
        const label = select.selectedOptions[0].text;
        select.disabled = true;
        if (value === '0' || !await updateDB(table, column, value, id)) {
            cell.textContent = previous;
            return;
        }
        cell.dataset.current = value;
        cell.textContent = includeId ? value + ' ' + label : label;
        refreshTableCell(cell);
    }, {once: true});
    cell.replaceChildren(select);
}

export async function updateLinkedListSelection(target) {
    const myDiv = target.closest("div");
    const id = myDiv.dataset.id;
    const val = target.value;
    const column = myDiv.dataset.column;
    const table = myDiv.dataset.table;
    target.setAttribute('data-current', target.value);
    if (await updateDB(table, column, val, id)) refreshTableCell(target);
}

export async function updateDateInput(target) {
    if (target.disabled) return;
    const { table, column, id } = target.dataset;
    if (target.checkValidity() && await updateDB(table, column, target.value, id)) {
        refreshTableCell(target);
    } else {
        target.value = target.defaultValue;
    }
}

export async function updateEditableSelect(target) {
    const table = target.getAttribute('data-table');
    const column = target.getAttribute('data-column');
    const value = target.value;
    const id = target.getAttribute('data-id');

    const saved = await updateDB(table, column, value, id);
    if (saved) refreshTableCell(target);
    return saved;
}
