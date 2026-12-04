import "../css/mycss.less";
import { globalConfiguration } from "./modules/mainFunction.js";
import "./listener/main_listener";

window.addEventListener("DOMContentLoaded", function () {
    if (document.getElementById("CurrentCompany-select")?.value) {
        globalConfiguration(false);
    }
});
