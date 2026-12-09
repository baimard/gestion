import { initializeSenderProfiles } from './modules/senderProfiles.js';
import { bindQontoDelivery } from './modules/qonto.js';
import "datatables.net-dt/css/dataTables.dataTables.css";
import "../css/mycss.less";

import { getProduitsById } from "./modules/ajaxRequest.js";
import { globalConfiguration } from "./modules/mainFunction.js";
import "./listener/main_listener";
import { Client } from "./objects/client.js";
import { capture, captureFacturX, captureFacturXml } from "./pdf";

window.addEventListener("DOMContentLoaded", function () {
    initializeSenderProfiles();
    bindQontoDelivery();
    globalConfiguration();

    const documentReady = Promise.all([
        Client.getClientByIdDevis(document.getElementById("devisid").dataset.id),
        getProduitsById(),
    ]);

    // Bouton 1 — Sauvegarder dans Nextcloud (pdf)
    document.getElementById("pdf").addEventListener("click", () => capture());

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

    documentReady.then(() => {
        document.documentElement.dataset.gestionDocumentReady = "true";
        document.dispatchEvent(new CustomEvent("gestion:document-ready"));
    });
});
