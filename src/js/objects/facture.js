import { escapeHtml } from "../modules/text.js";
import { showError } from "@nextcloud/dialogs";
import { translate as t } from '@nextcloud/l10n';
import { generateUrl } from "@nextcloud/router";
import { baseUrl, LoadDT, tableRow } from "../modules/mainFunction.js";
import { setCsrfRequestHeader } from "../modules/csrf.js";

export class Facture {

  static PAYMENT_MEANS = [
    ['10', t('gestion', 'Cash')],
    ['20', t('gestion', 'Cheque')],
    ['48', t('gestion', 'Payment card')],
    ['58', t('gestion', 'SEPA credit transfer')],
  ];

  static paymentMeans(canadian, stored) {
    if (!canadian) return stored === '30'
      ? [...Facture.PAYMENT_MEANS, ['30', t('gestion', 'Credit transfer')]] : Facture.PAYMENT_MEANS;
    return [
      ...Facture.PAYMENT_MEANS.filter(([code]) => code !== '58'),
      ['30', t('gestion', 'Direct deposit')],
      ['interac', t('gestion', 'Interac e-Transfer')],
      ...(stored === '58' ? [['58', t('gestion', 'Credit transfer')]] : []),
    ];
  }

  static normalizePaymentMeans(value, choices = Facture.PAYMENT_MEANS) {
    const paymentMeans = String(value ?? '').trim();
    if (choices.some(([code]) => code === paymentMeans)) {
      return paymentMeans;
    }

    const legacyPaymentMeans = {
      cash: '10',
      cheque: '20',
      check: '20',
      card: '48',
      'payment card': '48',
    };

    return legacyPaymentMeans[paymentMeans.toLowerCase()] ?? '';
  }

  /**
   * Facture object
   * @param myresp instantiate Facture object
   */
  constructor(myresp) {
    this.id = myresp.id;
    this.facturX = ['france', 'legacy'].includes(myresp.billing_mode);
    this.locked = Number(myresp.locked) === 1;
    this.canSendViaQonto = this.locked && myresp.billing_mode === 'france' && Boolean(document.getElementById('facture')?.dataset.qontoCompany);
    this.user_id = myresp.user_id;
    this.date = myresp.date ?? '';
    this.num = ((myresp.num == null || myresp.num.length === 0) ? '-' : myresp.num);
    this.version = ((myresp.version == null || myresp.version.length === 0) ? '-' : myresp.version);
    this.date_paiement = myresp.date_paiement ?? '';
    this.paymentChoices = Facture.paymentMeans(myresp.billing_mode === 'canada', String(myresp.type_paiement));
    this.type_paiement = Facture.normalizePaymentMeans(myresp.type_paiement, this.paymentChoices);
    this.dnum = ((myresp.dnum == null || myresp.dnum.length === 0) ? '-' : myresp.dnum);
    this.nom = ((myresp.nom == null || myresp.nom.length === 0) ? '-' : myresp.nom);
    this.prenom = ((myresp.prenom == null || myresp.prenom.length === 0) ? '-' : myresp.prenom);
    this.status_paiement = ((myresp.status_paiement == null || myresp.status_paiement.length === 0) ? '-' : myresp.status_paiement);
    this.id_devis = ((myresp.id_devis == null || myresp.id_devis.length === 0) ? '-' : myresp.id_devis);
    this.baseUrl = generateUrl(`/apps/gestion/facture/${this.id}/show`);
    for (const key of Object.keys(this)) {
      if (typeof this[key] === 'string' && key !== 'baseUrl') this[key] = escapeHtml(this[key]);
    }
  }

  /**
   * Get datatable row for a devis
   */
  getDTRow() {
    const dateInput = (column, label) =>
      `<input style="margin:0;padding:0;" class="inputDate" type="date" value="${this[column]}" data-table="facture" data-column="${column}" data-id="${this.id}" aria-label="${escapeHtml(label)}"${column === 'date' ? ' required' : ''}${this.locked ? ' disabled' : ''}/>`;
    const paymentMeansOptions = `<option value=""${this.type_paiement === '' ? ' selected' : ''} disabled>${t('gestion', 'Select a means of payment')}</option>` + this.paymentChoices.map(([code, label]) =>
      `<option value="${code}"${this.type_paiement === code ? ' selected' : ''}>${label}</option>`
    ).join('');
    let myrow = [
      `<div>${this.user_id}</div>`,
      `<div>${this.num}</div>`,
      dateInput('date', t('gestion', 'Date of service')),
      dateInput('date_paiement', t('gestion', 'Payment date')),
      `<select class="editableSelect" data-table="facture" data-column="type_paiement" data-id="${this.id}" aria-label="${t('gestion', 'Means of payment')}">${paymentMeansOptions}</select>`,
      `<div>${this.dnum} ${this.prenom} ${this.nom}</div>`,
      this.locked ? '' : `<div>${this.version}</div>`,
      `<div class="editable" data-table="facture" data-column="status_paiement" data-id="${this.id}" style="display:inline">${this.status_paiement}</div>`,
      `<details class="document-actions">
        <summary title="${t('gestion', 'Actions')}" aria-label="${t('gestion', 'Actions')}" class="material-symbols">more_horiz</summary>
        <div class="document-actions-menu">
          <a href="${this.baseUrl}" class="document-action"><span class="material-symbols">open_in_new</span><span>${t('gestion', 'Open')}</span></a>
          ${this.locked ? '' : `<button type="button" data-lock-invoice="${this.id}" data-document-label="${this.num}" class="document-action"><span class="material-symbols">lock</span><span>${t('gestion', 'Finalize and lock')}</span></button>`}
          <button type="button" data-url="${this.baseUrl}" class="document-action downloadDocumentPdf"><span class="material-symbols">download</span><span>${t('gestion', 'Download PDF')}</span></button>
          <button type="button" data-url="${this.baseUrl}" class="document-action sendDocumentMail"><span class="material-symbols">mail</span><span>${t('gestion', 'Send by email')}</span></button>
          ${this.canSendViaQonto ? `<button type="button" class="document-action" data-send-qonto="${this.id}" data-document-label="${this.num}"><span class="material-symbols" aria-hidden="true">send</span><span>${t('gestion', 'Send via Qonto')}</span></button>` : ''}
          ${this.canSendViaQonto ? `<button type="button" class="document-action" data-qonto-payment-link="${this.id}"><span class="material-symbols" aria-hidden="true">link</span><span>${t('gestion', 'Qonto payment link')}</span></button>` : ''}
          ${this.facturX ? `<button type="button" data-url="${this.baseUrl}" class="document-action downloadFacturX"><span class="material-symbols">receipt_long</span><span>${t('gestion', 'Factur-X PDF + XML')}</span></button>
          <button type="button" data-url="${this.baseUrl}" class="document-action downloadFacturXml"><span class="material-symbols">data_object</span><span>${t('gestion', 'Factur-X XML')}</span></button>` : ''}
          <button type="button" data-modifier="facture" data-id="${this.id}" data-table="facture" class="document-action deleteItem"><span class="material-symbols">delete</span><span>${t('gestion', 'Delete')}</span></button>
        </div>
      </details>`
    ];
    if (this.locked) {
      myrow[1] += `<span class="gestion-status">${t('gestion', 'Locked')}</span>`;
      myrow[4] = myrow[4].replace('<select ', '<select disabled ');
      myrow[8] = myrow[8].replace(/<button[^>]*class="document-action deleteItem"[\s\S]*?<\/button>/, '');
    }
    const payment = this.paymentChoices.find(([code]) => code === this.type_paiement)?.[1] ?? t('gestion', 'Select a means of payment');
    return tableRow(myrow, [
      this.user_id, this.num + (this.locked ? t('gestion', 'Locked') : ''), this.date, this.date_paiement,
      payment, `${this.dnum} ${this.prenom} ${this.nom}`, this.locked ? '' : this.version, this.status_paiement,
    ]);
  }

  static loadFactureDT(factureDT) {
    var oReq = new XMLHttpRequest();
    oReq.open('PROPFIND', baseUrl + '/getFactures', true);
    oReq.setRequestHeader("Content-Type", "application/json");
    setCsrfRequestHeader(oReq);
    oReq.onload = function(){
      if (this.status == 200) {
        LoadDT(factureDT, JSON.parse(this.response), Facture);
      }else{
        showError(this.response);
      }
    };
    oReq.send();
  }

}
