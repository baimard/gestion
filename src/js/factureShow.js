import { bindQontoDelivery } from './modules/qonto.js';
// import "@nextcloud/dialogs/dist/style.css";
import "datatables.net-dt/css/dataTables.dataTables.css";
import "../css/mycss.less";

import { getProduitsById, saveNextcloud } from "./modules/ajaxRequest.js";
import { globalConfiguration } from "./modules/mainFunction.js";
import "./listener/main_listener";
import { Client } from "./objects/client.js";
import { capture, captureFacturX, captureFacturXml, sendFacturXToIopole } from "./pdf";

window.addEventListener("DOMContentLoaded", function () {
    bindQontoDelivery();
    globalConfiguration();

    const documentReady = Promise.all([
        Client.getClientByIdDevis(document.getElementById("devisid").dataset.id),
        getProduitsById(),
    ]);

    // Bouton 1 — Sauvegarder dans Nextcloud (pdf)
    var pdf = document.getElementById("pdf");
    pdf.addEventListener("click", function(){ capture(saveNextcloud); });

    // Bouton 2 — Générer une facture électronique (pdf+xml)
    var facturx = document.getElementById("facturx");
    if (facturx) {
        facturx.addEventListener("click", function(){ captureFacturX(); });
    }

    // Bouton 3 — Générer la partie électronique (xml)
    var facturxXml = document.getElementById("facturx-xml");
    if (facturxXml) {
        facturxXml.addEventListener("click", function(){ captureFacturXml(); });
    }

    // Bouton 4 â€” Envoyer la facture Ã©lectronique Ã  Iopole
    var facturxIopole = document.getElementById("facturx-iopole");
    if (facturxIopole) {
        facturxIopole.addEventListener("click", function(){ sendFacturXToIopole(); });
    }

    documentReady.then(() => {
        document.documentElement.dataset.gestionDocumentReady = "true";
        document.dispatchEvent(new CustomEvent("gestion:document-ready"));
    });
});
