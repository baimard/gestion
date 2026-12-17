import { refreshTableCell } from "../../modules/mainFunction.js";
import { updateDB } from "../../modules/ajaxRequest.js";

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
