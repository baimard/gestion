import { initializeQontoPage } from './modules/qonto.js';
import "../css/mycss.less";
import "../css/qontoInvoices.less";
import { globalConfiguration } from "./modules/mainFunction.js";
import "./listener/main_listener";

window.addEventListener("DOMContentLoaded", function () {
    initializeQontoPage();
    if (document.getElementById("CurrentCompany-select")?.value) {
        globalConfiguration(false);
    }
});
