import "../css/mycss.less";

import { getAnnualTurnoverPerMonthNoVat, getMonthlyTaxes } from "./modules/ajaxRequest.js";
import { cur, globalConfiguration } from "./modules/mainFunction.js";
import "./listener/main_listener";
import { initializeTabs } from "./modules/tabs.js";
import { initializeInvoiceComparison } from "./modules/invoiceComparison.js";

window.addEventListener("DOMContentLoaded", function () {
    globalConfiguration();
    initializeTabs(document.getElementById("statistics-tabs"), panel => {
        if (panel.id === "turnover") return getAnnualTurnoverPerMonthNoVat(cur);
        if (panel.id === "monthly-taxes") return getMonthlyTaxes(cur);
        if (panel.id === "invoice-comparison") initializeInvoiceComparison();
    });
});
