import "datatables.net-dt/css/dataTables.dataTables.css";
import "../css/mycss.less";

import DataTable from "datatables.net";
import { globalConfiguration, optionDatatable } from "./modules/mainFunction.js";
import "./listener/main_listener";
import { Facture } from "./objects/facture.js";
import { bindQontoInvoiceList } from "./modules/qonto.js";
import { bindDirectPdfDownloads } from "./pdf.js";

window.addEventListener("DOMContentLoaded", function () {
    globalConfiguration();
    bindDirectPdfDownloads();
    bindQontoInvoiceList(document.getElementById('facture'));
    var dt = new DataTable(".tabledt",optionDatatable);
    Facture.loadFactureDT(dt);
});
