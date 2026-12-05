import { sortTable } from './modules/sortTable.js';
import { initializeTaxEditor } from './modules/companyTaxes.js';
import { qontoMessage } from './modules/qonto.js';
import { showError } from '@nextcloud/dialogs';
import { initializeSenderProfiles } from './modules/senderProfiles.js';
import { initializeCompanyLogoUpload } from './modules/logoUpload.js';
import "../css/mycss.less";

import { addShareUser, configuration, createCompany, deleteCompany, delShareUser, updateDBConfiguration} from "./modules/ajaxRequest.js";
import { globalConfiguration, parseConfigurationResponse } from "./modules/mainFunction.js";
import "./listener/main_listener";
import { setCurrencyList, setFormatList } from "./modules/list.js";
import { csrfHeaders } from "./modules/csrf.js";

const providerUrl = () => OC.generateUrl('/apps/gestion/einvoice/provider');

document.addEventListener('DOMContentLoaded', function() {
    sortTable(document.getElementById('shareUsersTable'), 'shareUsersTable', [1]);
    initializeTaxEditor();
    initializeSenderProfiles();
    initializeCompanyLogoUpload();
    if (document.getElementById('company-mode')) globalConfiguration(false);
    initializeCompanySettings();

    const providerSelect = document.getElementById('einvoice_provider');
    const providerSave = document.getElementById('save_einvoice_provider');

    if (providerSelect) {
        providerSelect.addEventListener('change', updateProviderVisibility);
    }

    if (providerSave) {
        providerSave.addEventListener('click', saveElectronicInvoiceProvider);
    }
    
    const createDialog = document.getElementById('company-create-dialog');
    const modePicker = document.getElementById('new-company-mode');
    modePicker.addEventListener('change', () => {
        for (const example of createDialog.querySelectorAll('[data-example-mode]')) {
            example.hidden = example.dataset.exampleMode !== modePicker.value;
        }
    });
    document.getElementById('newCompany').addEventListener('click', () => createDialog.showModal());
    document.getElementById('cancel-create-company').addEventListener('click', () => createDialog.close());
    const createButton = document.getElementById('confirm-create-company');
    createButton.addEventListener('click', async () => {
        createButton.disabled = true;
        try {
            await createCompany(modePicker.value);
        } catch {
            createButton.disabled = false;
            showError(t('gestion', 'Could not create the company. Please try again.'));
        }
    });
    document.getElementById('apply-billing-mode')?.addEventListener('click', async () => {
        const mode = document.getElementById('company-mode');
        const tax = document.getElementById('company-default-tax');
        if (mode.value !== mode.querySelector('[selected]')?.value &&
            !window.confirm(t('gestion', 'Apply this mode to new quotes? Existing documents keep their tax rules.'))) return;
        try {
            const response = await fetch(OC.generateUrl('/apps/gestion/company/billing-mode'), {
                method: 'POST', headers: csrfHeaders({'Content-Type': 'application/json'}),
                body: JSON.stringify({mode: mode.value, tax: mode.value === 'canada' ? tax?.value || 'both' : 'both',
                    company: Number(document.getElementById('CurrentCompany-select').value)}),
            });
            if (!response.ok) throw new Error(t('gestion', 'Unable to save this change.'));
            location.reload();
        } catch (error) { showError(error.message); }
    });

    var submitEmail = document.getElementById("submitEmail");
    if (submitEmail) {
        submitEmail.addEventListener('click', function() {
            addShareUser(document.getElementById("emailInput").value);
        });
    }

    document.querySelectorAll(".deleteShareUser").forEach(function(deleteShareUser) {
        deleteShareUser.addEventListener('click', function() {
            delShareUser(this.getAttribute('data-uid'));
        });
    });

    var deleteCompanyButton = document.getElementById("deleteCompany");
    if (deleteCompanyButton) {
        deleteCompanyButton.addEventListener("click", function() { deleteCompany(); });
    }

    document.body.addEventListener('focusout', callUpdateDBConfiguration);
    document.body.addEventListener('keydown', function(e) {
        if(e.key === "Enter") callUpdateDBConfiguration(e);
    });
    document.body.addEventListener('change', callUpdateDBConfiguration);

    function callUpdateDBConfiguration(e){
        if (e.target.readOnly || e.target.disabled) return;
        // A displayed legacy identifier can differ from its stored spelling. Only save edits.
        if (e.target.hasAttribute('data-french-registration') && e.type !== 'change') {
            if (e.key === 'Enter') e.target.blur();
            return;
        }
        if (e.target.classList.contains('editableConfiguration') || e.target.classList.contains('editableConfigurationSelect')) {
            if (e.target.hasAttribute('data-original-hint')) {
                const original = e.target.dataset.originalHint;
                delete e.target.dataset.originalHint;
                if (!e.target.value) {
                    e.target.value = original;
                    return;
                }
            }
            updateDBConfiguration(
                e.target.getAttribute('data-table'),
                e.target.getAttribute('data-column'),
                e.target.value,
                e.target.getAttribute('data-id')
            );
        }
    }
});

function initializeCompanySettings() {
    const trigger = document.getElementById('open_configuration_modal');
    if (!trigger) return;
    const dialog = document.getElementById('configuration_modal');
    const selector = dialog.querySelector('.configuration-section-select');
    const sections = dialog.querySelectorAll('.configuration-section');
    const links = dialog.querySelectorAll('.configuration-section-link');
    const content = dialog.querySelector('.configuration-sections');

    function selectSection(id) {
        selector.value = id;
        for (const section of sections) section.hidden = section.id !== id;
        for (const link of links) {
            if (link.hash === '#' + id) link.setAttribute('aria-current', 'true');
            else link.removeAttribute('aria-current');
        }
        content.scrollTop = 0;
    }

    for (const link of links) {
        link.addEventListener('click', event => {
            event.preventDefault();
            selectSection(link.hash.slice(1));
        });
    }
    selector.addEventListener('change', () => selectSection(selector.value));
    dialog.addEventListener('focusin', ({ target }) => {
        if (target.value && (target.value === target.placeholder || target.value === target.dataset.legacyHint)) {
            target.dataset.originalHint = target.value;
            target.value = '';
        }
    });
    dialog.querySelector('.modalClose').addEventListener('click', () => dialog.close());
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && dialog.open && !dialog.querySelector('[role="dialog"], dialog[open]')) {
            event.preventDefault();
            dialog.close();
        }
    });
    dialog.addEventListener('close', () => trigger.focus({ preventScroll: true }));

    function openDetails() {
        selectSection('configuration-general');
        dialog.showModal();
        configuration(loadConfigurationDT);
        if (document.getElementById('einvoice_provider')) loadElectronicInvoiceProvider();
    }
    trigger.addEventListener('click', openDetails);
    const url = new URL(window.location.href);
    const setupCompany = url.searchParams.get('setupCompany');
    if (setupCompany !== null) {
        url.searchParams.delete('setupCompany');
        history.replaceState(history.state, '', url);
        if (setupCompany === document.getElementById('CurrentCompany-select').value) {
            openDetails();
            const name = document.getElementById('entreprise');
            name.focus();
            name.select();
        }
    }
}

function updateProviderVisibility() {
    const provider = document.getElementById('einvoice_provider')?.value || '';
    const qonto = document.getElementById('einvoice-provider-qonto');
    if (qonto) qonto.hidden = provider !== 'qonto';
}

async function loadElectronicInvoiceProvider() {
    const status = document.getElementById('einvoice_provider_status');
    document.getElementById('einvoice_provider').disabled = true;
    document.getElementById('save_einvoice_provider').disabled = true;
    try {
        const response = await fetch(providerUrl(), {
            method: 'GET',
            headers: csrfHeaders({ 'Accept': 'application/json' })
        });
        if (!response.ok) throw new Error(await response.text());

        const payload = await response.json();
        const config = payload.configuration || {};
        const credentials = config.credentials || {};
        const menu = document.querySelector('[data-qonto-menu]');
        if (menu) menu.hidden = !(config.provider === 'qonto' && config.configured && config.canConfigure);

        document.getElementById('einvoice_provider').value = config.provider || '';
        const qonto = document.getElementById('einvoice-provider-qonto');
        if (qonto) {
            document.getElementById('qonto-login').value = credentials.login || '';
            const key = document.getElementById('qonto-key');
            key.value = '';
            key.placeholder = config.provider === 'qonto' && config.secretStored ? t('gestion', 'Secret stored — leave empty to keep it') : '';
            document.getElementById('qonto-bank').checked = credentials.bank_read === true;
            qonto.querySelectorAll('input').forEach(input => { input.disabled = !config.canConfigure; });
        }
        for (const id of ['einvoice_provider', 'save_einvoice_provider']) {
            document.getElementById(id).disabled = !config.canConfigure;
        }
        updateProviderVisibility();
        if (status) status.textContent = !config.canConfigure ? t('gestion', 'Only the company owner can configure the electronic invoice platform.') : config.configured ? t('gestion', 'Platform configured') : '';
    } catch (error) {
        if (status) status.textContent = t('gestion', 'Unable to load platform configuration');
        console.error(error);
    }
}

async function saveElectronicInvoiceProvider() {
    const status = document.getElementById('einvoice_provider_status');
    const provider = document.getElementById('einvoice_provider').value;
    const credentials = provider === 'qonto' ? {
        login: document.getElementById('qonto-login').value,
        client_secret: document.getElementById('qonto-key').value,
        bank_read: document.getElementById('qonto-bank').checked,
    } : {};

    if (status) status.textContent = t('gestion', 'Saving…');

    try {
        const response = await fetch(providerUrl(), {
            method: 'POST',
            headers: csrfHeaders({
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            }),
            body: JSON.stringify({ provider, credentials, company: document.getElementById('einvoice-provider-qonto')?.dataset.company }),
        });
        const payload = await response.json();
        if (!response.ok) throw new Error(qontoMessage(payload.message || 'Unable to save provider configuration'));
        await loadElectronicInvoiceProvider();
        if (status) status.textContent = payload.configured || provider === ''
            ? t('gestion', 'Saved')
            : t('gestion', 'Some required fields are missing');
    } catch (error) {
        if (status) status.textContent = error.message;
        console.error(error);
    }
}

function loadConfigurationDT(response) {
    const data = parseConfigurationResponse(response);

    data.forEach(function (myresp) {
        const textFields = [
            'entreprise', 'nom', 'prenom', 'adresse', 'legal_one', 'legal_two',
            'telephone', 'mail', 'tva_default', 'facture_prefixe', 'city_name',
            'zip_code', 'vat_number', 'iban', 'mentions_default', 'logo_width', 'logo_header_width',
            'logo_footer_width', 'logo_height', 'logo_header_height', 'logo_footer_height'
        ];

        textFields.forEach((field) => {
            const element = document.getElementById(field);
            if (element) element.value = myresp[field] ?? '';
        });

        setCurrencyList(myresp.devise, document.getElementById("currency"));
        setFormatList(myresp.format, document.getElementById("format"));

        [...textFields, 'currency', 'format'].forEach(function (field) {
            const element = document.getElementById(field);
            if (element) element.setAttribute("data-id", myresp.id);
        });
    });
}
