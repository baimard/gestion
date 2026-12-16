import "../css/mycss.less";

import { getAnnualTurnoverPerMonthNoVat, getMonthlyTaxes } from "./modules/ajaxRequest.js";
import { cur, globalConfiguration } from "./modules/mainFunction.js";
import "./listener/main_listener";

window.addEventListener("DOMContentLoaded", function () {
    globalConfiguration();
    getAnnualTurnoverPerMonthNoVat(cur);
    getMonthlyTaxes(cur);
});
