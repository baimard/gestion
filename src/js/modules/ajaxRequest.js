import { sortTable } from './sortTable.js';
import { renderTurnover } from "./statistics.js";
import { taxLabel, taxOptions } from './quebecTaxes.js';
import { escapeHtml } from "./text.js";
import { lineTotal } from './commercialMath.js';
import { showMessage, showSuccess, showError } from "@nextcloud/dialogs";
import { translate as t } from '@nextcloud/l10n'
import { baseUrl, cur, unitCurrency, quantityFormat, getCurrency, refreshTableCell } from "./mainFunction.js";
import { csrfHeaders, setCsrfRequestHeader } from "./csrf.js";

/**
 * Update data
 * @param table 
 * @param column 
 * @param data 
 * @param id 
 */
export async function updateDB(table, column, data, id) {
    const myData = {
        table: table,
        column: column,
        data: data,
        id: id,
    };
    try {
        const response = await fetch(baseUrl + '/update', {
            method: 'POST',
            headers: csrfHeaders({
                'Content-Type': 'application/json'
            }),
            body: JSON.stringify(myData)
        });

        if (response.ok) {
            showSuccess(t('gestion', 'Modification saved'));
            return true;
        } else {
            const result = await response.json().catch(() => ({}));
            showError(result.message || t('gestion', 'Unable to save this change.'));
            return false;
        }
    } catch {
        showError(t('gestion', 'There is an error with the format, please check the documentation'));
        return false;
    }
}


/**
 * Update data
 * @param table 
 * @param column 
 * @param data 
 * @param id 
 */
export function updateDBConfiguration(table, column, data, id) {
    var myData = {
        table: table,
        column: column,
        data: data,
        id: id,
    };

    fetch(baseUrl + '/updateConfiguration', {
        method: 'POST',
        headers: csrfHeaders({
            'Content-Type': 'application/json'
        }),
        body: JSON.stringify(myData)
    })
    .then(response => {
        if (response.ok) {
            showSuccess(t('gestion', 'Modification saved'));
        } else {
            showResponseError(response);
        }
    })
    .catch(() => {
        showError(t('gestion', 'There is an error with the format, please check the documentation'));
    });
}

/**
 * Create a new company
 */
export async function createCompany(mode) {
    const response = await fetch(baseUrl + '/createCompany', {
        method: 'PUT',
        body: JSON.stringify({mode}),
        headers: csrfHeaders({'Content-Type': 'application/json'}),
    });
    if (!response.ok) throw new Error('Company creation failed');
    const {id} = await response.json();
    window.location.assign(baseUrl + '/config?setupCompany=' + encodeURIComponent(id));
}

/**
 * Delete a company
 */
export function deleteCompany() {
    if (window.confirm(t('gestion', 'Are you sure you want to delete? (All data will be lost)'))) {
        fetch(baseUrl + '/deleteCompany', {
            method: 'DELETE',
            headers: csrfHeaders({
                'Content-Type': 'application/json'
            })
        })
        .then(response => {
            if (response.ok) {
                // Request successful
                showSuccess(t('gestion', 'Company deleted'));
                location.reload();
            } else {
                showResponseError(response);
            }
        })
        .catch(() => {
            showError(t('gestion', 'There is an error.'));
        });
    }
}

/**
 * Update session var
 * @param table 
 * @param column 
 */
export function updateCurrentCompany(companyID) {
    var myData = {
        companyID: companyID
    };
    
    fetch(baseUrl + '/updateSession', {
        method: 'POST',
        headers: csrfHeaders({
            'Content-Type': 'application/json'
        }),
        body: JSON.stringify(myData)
    })
    .then(response => {
        if (response.ok) {
            // Request successful
            showSuccess(t('gestion', 'Modification saved'));
            window.location.reload();
        } else {
            // Request failed
            showError(t('gestion', 'There is an error with the format, please check the documentation'));
        }
    })
    .catch(() => {
        // Connection error
        showError(t('gestion', 'There is an error with the format, please check the documentation'));
    });
}


/**
 * Duplicate data
 * @param table
 * @param id 
 */
export async function duplicateDB(table, id, callback=null, modifier=null, targetMode=null) {
    var myData = {
        table: table,
        id: id,
        targetMode,
    };
    let message = t('gestion', 'Are you sure you want to duplicate?');
    if (targetMode) {
        try {
            const response = await fetch(baseUrl + '/quotes/copy-preview', {
                method: 'POST', headers: csrfHeaders({'Content-Type': 'application/json'}),
                body: JSON.stringify({id, targetMode}),
            });
            if (!response.ok) return showResponseError(response);
            const {original, copy, originalCurrency, currency} = await response.json();
            const money = (amount, code) => new Intl.NumberFormat(cur.resolvedOptions().locale, {style: 'currency', currency: code}).format(amount);
            message = t('gestion', 'Create a draft in the current mode? Review its taxes and total before invoicing.')
                + '\n' + money(original, originalCurrency) + ' → ' + money(copy, currency);
            if (currency === originalCurrency) message += ' (' + money(copy - original, currency) + ')';
        } catch { return showError(t('gestion', 'Unable to save this change.')); }
    }
    if (window.confirm(message)) {
        fetch(baseUrl + '/duplicate', {
            method: 'PUT',
            headers: csrfHeaders({
                'Content-Type': 'application/json'
            }),
            body: JSON.stringify(myData)
        })
        .then(response => {
            if (response.ok) {
                showSuccess(t('gestion', 'Duplicated'));
                callback(modifier);
            } else {
                showResponseError(response);
            }
        })
        .catch(error => {
            showError(error);
        });
    } else {
        showMessage(t('gestion', 'Nothing changed'));
    }
}


/**
 * Delete data
 * @param table
 * @param id 
 */
export function deleteDB(table, id, callback=null, modifier=null) {
    var myData = {
        table: table,
        id: id,
    };
    if (window.confirm(t('gestion', 'Are you sure you want to delete?'))) {
        fetch(baseUrl + '/delete', {
            method: 'DELETE',
            headers: csrfHeaders({
                'Content-Type': 'application/json'
            }),
            body: JSON.stringify(myData)
        })
        .then(response => {
            if (response.ok) {
                showSuccess(t('gestion', 'Modification saved'));
                callback(modifier);
            } else {
                showResponseError(response);
            }
        })
        .catch(error => {
            showError(error);
        });
    } else {
        showMessage(t('gestion', 'Nothing changed'));
    }
}

/**
 * Delete data
 * @param table
 * @param id 
 */
export function drop(id, callback=null, modifier=null, value='up') {
    var myData = {
        table: 'produit_devis',
        id: id,
        value: value
    };
    
    fetch(baseUrl + '/drop', {
        method: 'POST',
        headers: csrfHeaders({
            'Content-Type': 'application/json'
        }),
        body: JSON.stringify(myData)
    })
    .then(response => {
        if (response.ok) {
            callback(modifier);
        } else {
            showResponseError(response);
        }
    })
    .catch(error => {
        showError(error);
    });

}

async function persistProductOrder(devisId, productQuoteIds) {
    const response = await fetch(baseUrl + '/reorder-products', {
        method: 'POST',
        headers: csrfHeaders({ 'Content-Type': 'application/json' }),
        body: JSON.stringify({ devisId, productQuoteIds })
    });
    if (!response.ok) {
        const result = await response.json().catch(() => ({}));
        throw new Error(result.message || t('gestion', 'Unable to save the product order.'));
    }
}

function bindProductDragAndDrop(tbody, devisId) {
    if (tbody.dataset.dragBound === 'true') return;
    tbody.dataset.dragBound = 'true';
    let draggedRow = null;
    let initialOrder = [];

    tbody.addEventListener('dragstart', event => {
        const handle = event.target.closest('.product-drag-handle');
        if (!handle) return;
        draggedRow = handle.closest('.product-quote-row');
        initialOrder = [...tbody.querySelectorAll('.product-quote-row')].map(row => Number(row.dataset.pdid));
        draggedRow.classList.add('dragging');
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', draggedRow.dataset.pdid);
    });

    tbody.addEventListener('dragover', event => {
        const targetRow = event.target.closest('.product-quote-row');
        if (!draggedRow || !targetRow) return;
        event.preventDefault();
        if (targetRow === draggedRow) return;
        const insertAfter = event.clientY > targetRow.getBoundingClientRect().top + targetRow.offsetHeight / 2;
        tbody.insertBefore(draggedRow, insertAfter ? targetRow.nextSibling : targetRow);
    });

    tbody.addEventListener('drop', event => {
        if (draggedRow) event.preventDefault();
    });

    tbody.addEventListener('dragend', async () => {
        draggedRow?.classList.remove('dragging');
        const finalOrder = [...tbody.querySelectorAll('.product-quote-row')].map(row => Number(row.dataset.pdid));
        draggedRow = null;

        if (initialOrder.join(',') === finalOrder.join(',')) return;

        try {
            await persistProductOrder(Number(devisId), finalOrder);
            showSuccess(t('gestion', 'Product order saved.'));
        } catch (error) {
            showError(error.message);
            getProduitsById();
        }
    });
}

/**
 * 
 */
export function getStats() {
    fetch(baseUrl + '/getStats', {
        method: 'PROPFIND',
        headers: csrfHeaders({
            'Content-Type': 'application/json'
        }),
    })
    .then(response => {
        if (response.ok) {
            return response.json();
        } else {
            throw new Error('Error: ' + response.status);
        }
    })
    .then(data => {
        document.getElementById("statsclient").textContent = data.client;
        document.getElementById("statsdevis").textContent = data.devis;
        document.getElementById("statsfacture").textContent = data.facture;
        document.getElementById("statsproduit").textContent = data.produit;
    })
    .catch(error => {
        showError(error);
    });
}


/**
 * 
 * @param {*} f1 
 */
export function configuration(f1) {
    const request = new XMLHttpRequest();
    request.open('PROPFIND', baseUrl + '/getConfiguration', false);
    request.setRequestHeader('Content-Type', 'application/json');
    setCsrfRequestHeader(request);
    request.onload = function () {
        if (request.status >= 200 && request.status < 300) {
            f1(request.responseText);
        } else {
            showError(request.responseText);
        }
    };
    request.onerror = function () {
        showError(request.responseText);
    };
    request.send();
}

/**
 * 
 */
export function isconfig() {
    fetch(baseUrl + '/isconfig', {
        method: 'GET',
        headers: csrfHeaders({
            'Content-Type': 'application/json'
        })
    })
    .then(response => response.json())
    .then(response => {
        if (!response) {
            window.location.assign(OC.generateUrl('/apps/gestion/config'));
        }
    })
    .catch(error => {
        showError(error);
    });
}

/**
 * 
 * @param {*} cur 
 */
export function getAnnualTurnoverPerMonthNoVat(cur) {
    fetch(baseUrl + '/getAnnualTurnoverPerMonthNoVat', {
        method: 'PROPFIND',
        headers: csrfHeaders({
            'Content-Type': 'application/json'
        })
    })
    .then(response => {
        if (response.ok) {
            return response.json();
        } else {
            throw new Error('Error: ' + response.status);
        }
    })
    .then(data => {
        renderTurnover(JSON.parse(data), cur);
        sortTable(document.getElementById('Statistical'), 'Statistical');
    })
    .catch(() => {
        const status = document.getElementById('statistics-status');
        status.hidden = false;
        status.textContent = t('gestion', 'Unable to load statistics.');
        status.setAttribute('role', 'alert');
    });
}

/**
 * 
 * @param {*} myCase 
 */
export async function updateEditable(myCase) {

    let value = myCase.innerText;

    if (myCase.dataset.column === "vat") {
        value = value.replace('%', '');
    }

    const saved = await updateDB(
        myCase.dataset.table,
        myCase.dataset.column,
        value,
        myCase.dataset.id
    );

    if (saved && myCase.hasAttribute('data-raw-value')) myCase.dataset.rawValue = value;
    myCase.removeAttribute('contenteditable');
    if (saved) refreshTableCell(myCase);

    if (saved && myCase.dataset.modifier === 'getProduitsById') {
        await getProduitsById();
    }

    return saved;
}

/**
 * 
 * @param {*} myCase 
 */

/**
 * 
 * @param {*} lp 
 * @param {*} id 
 * @param {*} produitid 
 */
/**
 * Get a product in database using id
 */
export function getProduitsById() {
    const devis_id = document.getElementById('devisid').dataset.id;
    const myData = { numdevis: devis_id };

    return fetch(baseUrl + '/getProduitsById', {
        method: 'POST',
        headers: csrfHeaders({
            'Content-Type': 'application/json'
        }),
        body: JSON.stringify(myData)
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok ' + response.statusText);
        }
        return response.json();
    })
    .then(async data => {
        const config = document.querySelector('[data-document-settings]').dataset.documentSettings;
        getCurrency([JSON.parse(config)]);
        const produitsBody = document.querySelector('#produits tbody');
        produitsBody.innerHTML = '';
        let totalHTGlobal = 0;
        let totalTVAGlobal = 0;
        let totalTTCGlobal = 0;

        const vatGroups = {};
        const taxGroups = new Map();
        const customGroups = new Map();
        const customRate = new Intl.NumberFormat(cur.resolvedOptions().locale, {maximumFractionDigits: 6});
        const taxRate = new Intl.NumberFormat(cur.resolvedOptions().locale, {maximumFractionDigits: 3});
        const isInvoice = document.getElementById('produits').dataset.type === 'facture';
        const readOnly = isInvoice || document.querySelector('[data-document-lock]')?.dataset.locked === '1';
        var res = JSON.parse(data);

        res.forEach(myresp => {
            for (const field of ['reference', 'description', 'comment']) myresp[field] = escapeHtml(myresp[field]);
            const vat = parseFloat(myresp.vat || 0);
            const detail = myresp.tax_detail;
            let taxes = vat + ' %';
            let lineGross = lineTotal(myresp) * (1 + vat / 100);
            if (detail) {
                const amounts = detail.taxes.map(tax => {
                    const label = taxLabel(tax.name.toLowerCase()) + ' ' + taxRate.format(tax.rate / 1000) + ' %';
                    const group = taxGroups.get(label) || {quantity: 0, net: 0, cents: 0};
                    group.quantity += Number(myresp.quantite);
                    group.net += detail.net;
                    group.cents += tax.cents;
                    taxGroups.set(label, group);
                    return escapeHtml(label);
                });
                taxes = amounts.join('<br>') || escapeHtml(taxLabel(detail.treatment));
                if (!readOnly) {
                    taxes += `<select data-html2canvas-ignore class="quebec-line-tax" data-id="${myresp.pdid}" aria-label="${t('gestion', 'Line taxes')}">${taxOptions(myresp.quebec_tax)}</select>`;
                }
                lineGross = (detail.net + detail.taxes.reduce((sum, tax) => sum + tax.cents, 0)) / 100;
            }
            for (const tax of myresp.custom_taxes || []) {
                const label = tax.name + ' ' + customRate.format(Number(tax.rate)) + ' %';
                const group = customGroups.get(tax.id) || {label, net: 0, quantity: 0, cents: 0};
                group.quantity += Number(myresp.quantite);
                group.net += Math.round(lineTotal(myresp) * 100);
                group.cents += tax.cents;
                customGroups.set(tax.id, group);
                taxes += '<br>' + new Option(label).innerHTML;
                lineGross += tax.cents / 100;
            }
            const reference = readOnly
                ? `<span>${myresp.reference}</span>`
                : `<button type="button" data-val="${myresp.pid}" data-id="${myresp.pdid}" class="product-reference-selector" title="${t('gestion', 'Click here to change the product')}"><span>${myresp.reference}</span></button>`;
            const deleteAction = readOnly
                ? ''
                : `<div data-html2canvas-ignore data-modifier="getProduitsById" data-id="${myresp.pdid}" data-table="produit_devis" class="deleteItem material-symbols">delete</div>`;
            const orderCell = isInvoice
                ? ''
                : readOnly ? '<td data-html2canvas-ignore class="product-order-cell"></td>' : `<td data-html2canvas-ignore class="product-order-cell"><button type="button" draggable="true" class="product-drag-handle" title="${t('gestion', 'Drag to reorder')}" aria-label="${t('gestion', 'Drag to reorder')}"><span class="material-symbols">drag_indicator</span></button></td>`;

            if(myresp.header > 0){
                produitsBody.innerHTML += `<tr class="${isInvoice ? '' : 'product-quote-row'}" data-pdid="${myresp.pdid}" style="background-color:rgb(198, 198, 198);">
                    ${orderCell}
                    <td COLSPAN="9">
                        <div>
                            ${reference}
                            ${deleteAction}
                        </div>
                    </td>
                </tr>
                `
            }else{
                produitsBody.innerHTML += `<tr class="${isInvoice ? '' : 'product-quote-row'}" data-pdid="${myresp.pdid}">
                    ${orderCell}
                    <td>
                        <div>
                            ${reference}
                            ${deleteAction}
                        </div>
                    </td>
                    <td class="document-description">${myresp.description}</td>
                    <td class="document-comment">
                        <div class="${readOnly ? '' : 'editable'}" data-table="produit_devis" data-column="comment" data-id="${myresp.pdid}">
                            ${myresp.comment.length === 0 ? '-' : myresp.comment}
                        </div>
                    </td>
                    <td class="document-amount" data-sort-value="${Number(myresp.quantite)}">
                        <div class="${readOnly ? '' : 'editableNumber getProduitsById'}" style="display:inline;" data-modifier="getProduitsById" data-table="produit_devis" data-column="quantite" data-raw-value="${Number(myresp.quantite)}" data-id="${myresp.pdid}">
                            ${quantityFormat.format(myresp.quantite)}
                        </div>
                    </td>
                    <td class="document-amount" data-sort-value="${Number(myresp.prix_unitaire)}">${unitCurrency.format(myresp.prix_unitaire)}</td>
                    <td class="document-amount" data-sort-value="${Number(myresp.discount || 0)}"><span class="${readOnly ? '' : 'editableNumber getProduitsById'}" data-modifier="getProduitsById" data-table="produit_devis" data-column="discount" data-id="${myresp.pdid}">${Number(myresp.discount || 0)}</span> %</td>
                    <td class="document-amount" data-sort-value="${lineTotal(myresp)}">${cur.format(lineTotal(myresp))}</td>
                    <td class="document-amount">${taxes}</td>
                    <td class="document-amount" data-sort-value="${lineGross}">${cur.format(lineGross)}</td>
                </tr>`;

                const quantity = Number(myresp.quantite);
                const totalHT = lineTotal(myresp);
                totalHTGlobal += totalHT;
                if (detail) return;
                const totalTVA = totalHT * (vat / 100);
                const totalTTC = totalHT + totalTVA;

                if (!vatGroups[vat]) {
                    vatGroups[vat] = {
                        quantity: 0,
                        rate: vat,
                        totalHT: 0,
                        totalTVA: 0,
                        totalTTC: 0
                    };
                }

                vatGroups[vat].quantity += quantity;
                vatGroups[vat].totalHT += totalHT;
                vatGroups[vat].totalTVA += totalTVA;
                vatGroups[vat].totalTTC += totalTTC;


            }
        }); 

        if (!isInvoice) {
            bindProductDragAndDrop(produitsBody, devis_id);
        }

        totalTVAGlobal = 0;
        Object.values(vatGroups).forEach(group => {
            group.totalTVA = Math.round((group.totalHT * group.rate / 100 + Number.EPSILON) * 100) / 100;
            group.totalTTC = group.totalHT + group.totalTVA;
            totalTVAGlobal += group.totalTVA;
        });
        for (const group of taxGroups.values()) totalTVAGlobal += group.cents / 100;
        for (const group of customGroups.values()) totalTVAGlobal += group.cents / 100;
        totalTTCGlobal = totalHTGlobal + totalTVAGlobal;
        const totalBody = document.getElementById('totaldevis')?.querySelector('tbody');
        if (totalBody) totalBody.innerHTML = '';

        function addTaxRow(label, group) {
            const row = totalBody?.insertRow();
            if (!row) return;
            row.insertCell().textContent = group.quantity;
            const addAmount = cents => {
                const cell = row.insertCell();
                cell.textContent = cur.format(cents / 100);
                cell.dataset.sortValue = String(cents / 100);
            };
            addAmount(group.net);
            row.insertCell().textContent = label;
            addAmount(group.cents);
            if (totalBody.closest('table').tHead.rows[0].cells.length === 5) addAmount(group.net + group.cents);
        }
        for (const [label, group] of taxGroups) addTaxRow(label, group);
        for (const group of customGroups.values()) addTaxRow(group.label, group);
        Object.keys(vatGroups).forEach(vat => {
            const row = `
                <tr>
                    <td>${vatGroups[vat].quantity}</td>
                    <td class="document-amount" data-sort-value="${vatGroups[vat].totalHT}">${cur.format(vatGroups[vat].totalHT)}</td>
                    <td class="document-amount" data-sort-value="${Number(vat)}">${vat} %</td>
                    <td class="document-amount" data-sort-value="${vatGroups[vat].totalTVA}">${cur.format(vatGroups[vat].totalTVA)}</td>
                    <td class="document-amount" data-sort-value="${vatGroups[vat].totalTTC}">${cur.format(vatGroups[vat].totalTTC)}</td>
                </tr>
            `;

            totalBody?.insertAdjacentHTML('beforeend', row);
        });

        if (window.self === window.top) {
            const lines = produitsBody.closest('table');
            lines.dataset.documentSort = '';
            const prefix = isInvoice ? 'invoice' : 'quote';
            sortTable(lines, prefix + 'Lines', isInvoice ? [] : [0]);
            if (totalBody) {
                const totals = totalBody.closest('table');
                totals.dataset.documentSort = '';
                sortTable(totals, prefix + 'TaxTotals');
            }
        }

        const totalGlobalBody = document.getElementById('totalglobal').querySelector('tbody');

        totalGlobalBody.innerHTML = `
            <tr>
                <td class="document-amount">${cur.format(totalHTGlobal)}</td>
                <td class="document-amount">${cur.format(totalTVAGlobal)}</td>
                <td class="document-amount">${cur.format(totalTTCGlobal)}</td>
            </tr>
        `;
    })
    .catch(error => {
        showError(error);
    });
}


/**
 * Save pdf in nextcloud
 * @param {*} myData 
 */
export function saveNextcloud(myData) {
    fetch(baseUrl + '/savePDF', {
        method: 'POST',
        headers: csrfHeaders({
            'Content-Type': 'application/json'
        }),
        body: JSON.stringify(myData)
    })
    .then(response => {
        if (response.ok) {
            const folder = myData.folder;
            showMessage(t('gestion', 'Save in') + " " + folder);
        } else {
            throw new Error('There is an error');
        }
    })
    .catch(error => {
        showMessage(t('gestion', 'There is an error'));
        console.error(error);
    });
  };

export function generateFacturXmlRequest(factureId, name, folder) {
    return fetch(baseUrl + '/generateFacturXml', {
        method: 'POST',
        headers: csrfHeaders({
            'Content-Type': 'application/json'
        }),
        body: JSON.stringify({ factureId, name, folder })
    })
    .then(response => {
        if (!response.ok) {
            return response.json().then(err => { throw new Error(err.message || 'Server error'); });
        }
        return response.blob();
    })
    .then(blob => {
        const url = window.URL.createObjectURL(blob);
        const a   = document.createElement('a');
        a.href     = url;
        a.download = name;
        a.click();
        window.URL.revokeObjectURL(url);
        showMessage(t('gestion', 'Factur-X XML file generated and saved.'));
    })
    .catch(error => {
        showMessage(t('gestion', 'Error generating the XML: ') + error.message);
        console.error(error);
    });
};

/**
 * 
 */

export function addShareUser(email){
    var myData = {
        email: email
    };

    fetch(baseUrl + '/addShareUser', {
        method: 'POST',
        headers: csrfHeaders({
            'Content-Type': 'application/json'
        }),
        body: JSON.stringify(myData)
    })
    .then(response => {
        if (response.status >= 200 && response.status < 300) {
            window.location.reload();
        } else {
            return response.json();
        }
    })
    .then(data => {
        showMessage(t('gestion', 'Information : ') + data.data);
    })
    
};

export function delShareUser(uid){
    var myData = {
        uid: uid
    };

    fetch(baseUrl + '/delShareUser', {
        method: 'DELETE',
        headers: csrfHeaders({
            'Content-Type': 'application/json'
        }),
        body: JSON.stringify(myData)
    })
    .then(response => {
        if (response.status >= 200 && response.status < 300) {
            window.location.reload();
        } else {
            return response.json();
        }
    })
    .then(data => {
        showError(t('gestion', 'Information : ') + data.data);
    })
};

async function showResponseError(response) {
    const result = await response.json().catch(() => ({}));
    if (result.message === 'This record is still referenced by another document.') {
        showError(t('gestion', 'This record is still referenced by another document.'));
    } else {
        showError(result.message || t('gestion', 'The operation could not be completed. Check whether the document or its linked data is locked.'));
    }
}
