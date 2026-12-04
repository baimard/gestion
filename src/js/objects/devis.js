import { escapeHtml } from "../modules/text.js";
import { generateUrl } from "@nextcloud/router";
import { updateDB } from "../modules/ajaxRequest.js";
import { baseUrl, checkSelectPurJs, LoadDT, showDone } from "../modules/mainFunction.js";
import { csrfHeaders, setCsrfRequestHeader } from "../modules/csrf.js";
import { showError } from "@nextcloud/dialogs";

export class Devis {

  /**
   * Devis object
   * @param myresp instantiate devis object
   */
  constructor(myresp) {
    this.id = myresp.id;
    this.mode = myresp.billing_mode;
    this.locked = Number(myresp.locked) === 1;
    this.user_id = myresp.user_id;
    this.date = ((myresp.date == null || myresp.date.length === 0) ? '-' : myresp.date);
    this.num = ((myresp.num == null || myresp.num.length === 0) ? '-' : myresp.num);
    this.cid = ((myresp.cid == null || myresp.cid.length === 0) ? '-' : myresp.cid);
    this.entreprise = ((myresp.entreprise == null || myresp.entreprise.length === 0) ? '-' : myresp.entreprise);
    this.nom = ((myresp.nom == null || myresp.nom.length === 0) ? '-' : myresp.nom);
    this.prenom = ((myresp.prenom == null || myresp.prenom.length === 0) ? '-' : myresp.prenom);
    this.version = ((myresp.version == null || myresp.version.length === 0) ? '-' : myresp.version);
    this.mentions = ((myresp.mentions == null || myresp.mentions.length === 0) ? '-' : myresp.mentions);
    this.baseUrl = generateUrl(`/apps/gestion/devis/${this.id}/show`);
    for (const key of Object.keys(this)) {
      if (typeof this[key] === 'string' && key !== 'baseUrl') this[key] = escapeHtml(this[key]);
    }
  }

  /**
   * Get datatable row for a devis
   */
  getDTRow() {
    let myrow = [
      `<div>${this.user_id}</div>`,
      `<input class="inputDate" type="date" value="${this.date}" data-table="devis" data-column="date" data-id="${this.id}"/>`,
      `<div class="gestion-quote-number"><a href="${this.baseUrl}" class="gestion-quote-lock${this.locked ? ' is-locked' : ''}" title="${this.locked ? t('gestion', 'View quote locked by its invoice') : t('gestion', 'View editable quote')}" aria-label="${this.locked ? t('gestion', 'View quote locked by its invoice') : t('gestion', 'View editable quote')}"><span class="material-symbols-outlined" aria-hidden="true">${this.locked ? 'lock' : 'lock_open'}</span></a><div class="inline editable" data-table="devis" data-column="num" data-id="${this.id}">${this.num}</div></div>`,
      `<div class="loadSelect_listclient" data-table="devis" data-column="id_client" data-id="${this.id}" data-current="${this.cid}">${this.entreprise} - ${this.prenom} ${this.nom}</div>`,
      `<div class="inline editable" data-table="devis" data-column="version" data-id="${this.id}">${this.version}</div>`,
      `<div class="editable" data-table="devis" data-column="mentions" data-id="${this.id}">${this.mentions}</div>`,
      `<details class="document-actions">
        <summary title="${t('gestion', 'Actions')}" aria-label="${t('gestion', 'Actions')}" class="material-symbols">more_horiz</summary>
        <div class="document-actions-menu">
          <a href="${this.baseUrl}" class="document-action"><span class="material-symbols">open_in_new</span><span>${t('gestion', 'Open')}</span></a>
          <button type="button" data-url="${this.baseUrl}" class="document-action downloadDocumentPdf"><span class="material-symbols">download</span><span>${t('gestion', 'Download PDF')}</span></button>
          <button type="button" data-url="${this.baseUrl}" class="document-action sendDocumentMail"><span class="material-symbols">mail</span><span>${t('gestion', 'Send by email')}</span></button>
          <button type="button" data-devis-id="${this.id}" class="document-action createInvoiceFromQuote"><span class="material-symbols">receipt_long</span><span>${t('gestion', 'Create invoice')}</span></button>
          <button type="button" data-modifier="devis" data-id="${this.id}" data-table="devis" class="document-action duplicateItem"><span class="material-symbols">content_copy</span><span>${t('gestion', 'Duplicate')}</span></button>
          ${this.mode !== document.querySelector('.gestion-nav')?.dataset.companyMode ?
            `<button type="button" data-table="devis" data-modifier="devis" data-id="${this.id}" data-copy-mode="true" class="document-action duplicateItem">${t('gestion', 'Copy in current billing mode')}</button>` : ''}
          <button type="button" data-modifier="devis" data-id="${this.id}" data-table="devis" class="document-action deleteItem"><span class="material-symbols">delete</span><span>${t('gestion', 'Delete')}</span></button>
        </div>
      </details>`
    ];
    if (this.locked) {
      myrow = myrow.map(html => html.replaceAll('class="inputDate"', 'disabled class="inputDate"').replaceAll('inline editable', 'inline').replaceAll('loadSelect_listclient', 'locked-client'));
      myrow[6] = myrow[6].replace(/<button[^>]*class="document-action deleteItem"[\s\S]*?<\/button>/, '');
    }
    return myrow;
  }

  /**
   * 
   * @param {*} dt 
   */
  static newDevis(dt) {
    fetch(baseUrl + '/devis/insert', {
      method: 'POST',
      headers: csrfHeaders()
    })
    .then(response => {
      if (response.ok) {
      showDone();
      Devis.loadDevisDT(dt);
      } else {
      return response.text().then(text => { throw new Error(text) });
      }
    })
    .catch(error => showError(error.message));
  }

  /**
   * Load devis ajax
   * @param devisDT devis datatable
   */
  static loadDevisDT(devisDT) {
    var oReq = new XMLHttpRequest();
    oReq.open('PROPFIND', baseUrl + '/getDevis', true);
    oReq.setRequestHeader("Content-Type", "application/json");
    setCsrfRequestHeader(oReq);
    oReq.onload = function(){
      if (this.status == 200) {
        LoadDT(devisDT, JSON.parse(this.response), Devis);
      }else{
        showError(this.response);
      }
    };
    oReq.send();
  }

  static getDevis(callback){
    fetch(baseUrl + '/getDevis', {
      method: 'PROPFIND',
      headers: csrfHeaders({
      'Content-Type': 'application/json'
      })
    })
    .then(response => {
      if (response.ok) {
        return response.json();
      } else {
        return response.text().then(text => { throw new Error(text) });
      }
    })
    .then(data => callback(data))
    .catch(error => showError(error.message));
  }

  static loadDevisList_dnum(e){
    Devis.getDevis( response => {
      var selectElement = document.createElement("select");
      selectElement.dataset.current = e.target.dataset.current;
      selectElement.dataset.id = e.target.dataset.id;
      selectElement.dataset.old = e.target.innerHTML;

      selectElement.addEventListener("change", el=>{
        if(el.target.value != 0){
          updateDB(el.target.parentElement.dataset.table,
            el.target.parentElement.dataset.column,
            el.target.value,
            el.target.parentElement.dataset.id
          );

          var parentElement = el.target.parentElement;
          parentElement.textContent = el.target.options[el.target.selectedIndex].text;
          parentElement.dataset.current = el.target.value;
        }else{
          var parentElement = el.target.parentElement
          parentElement.innerHTML = el.target.dataset.old
        }
      });

      var option = document.createElement("option");
        option.value = 0;
        option.text = t('gestion', 'Cancel');
        selectElement.appendChild(option);

      JSON.parse(response).forEach(myresp => {
        var option = document.createElement("option");
        option.value = myresp.id;
        option.text = myresp.num + ' ' + myresp.prenom + ' ' + myresp.nom;
        selectElement.appendChild(option);
      });
      
      checkSelectPurJs(selectElement);

      e.target.innerHTML = ''
      e.target.appendChild(selectElement);
    });
  }
}
