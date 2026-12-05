import { qontoMessage, renderQontoReads } from './modules/qonto.js';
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
    initializeSenderProfiles();
    initializeCompanyLogoUpload();
    if (document.getElementById('company-mode')) globalConfiguration(false);
    initializeConfigurationSectionNavigation();

    const providerSelect = document.getElementById('einvoice_provider');
    const providerSave = document.getElementById('save_einvoice_provider');

    if (providerSelect) {
        providerSelect.addEventListener('change', updateProviderVisibility);
    }

    if (providerSave) {
        providerSave.addEventListener('click', saveElectronicInvoiceProvider);
    }
    
    var HelpSection = document.getElementById("HelpSection");
    HelpSection.addEventListener("click", function(){
        var modal = document.getElementById("ConfigurationHelp");
        modal.style.display = "block";
    });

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

    const detailsButton = document.getElementById('open_configuration_modal');
    if (detailsButton) {
        const modal = document.getElementById('configuration_modal');
        const openDetails = () => {
            modal.style.display = 'block';
            configuration(loadConfigurationDT);
            if (providerSelect) loadElectronicInvoiceProvider();
            document.getElementById('entreprise').focus();
        };
        detailsButton.addEventListener('click', openDetails);
        const url = new URL(window.location.href);
        const setupCompany = url.searchParams.get('setupCompany');
        if (setupCompany !== null) {
            url.searchParams.delete('setupCompany');
            history.replaceState(history.state, '', url);
            if (setupCompany === document.getElementById('CurrentCompany-select').value) {
                openDetails();
                document.getElementById('entreprise').select();
            }
        }
        modal.addEventListener('keydown', event => {
            if (event.key === 'Escape') modal.querySelector('.modalClose').click();
        });
        modal.querySelector('.modalClose').addEventListener('click', () => detailsButton.focus());
    }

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
        if (e.target.classList.contains('editableConfiguration') || e.target.classList.contains('editableConfigurationSelect')) {
            updateDBConfiguration(
                e.target.getAttribute('data-table'),
                e.target.getAttribute('data-column'),
                e.target.value,
                e.target.getAttribute('data-id')
            );
        }
    }
});

function initializeConfigurationSectionNavigation() {
    const sectionsContainer = document.querySelector('.configuration-sections');
    const links = [...document.querySelectorAll('.configuration-section-link')];
    if (!sectionsContainer || links.length === 0) return;

    const setActiveLink = (activeLink) => {
        links.forEach(link => link.classList.toggle('active', link === activeLink));
    };

    links.forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
            const section = document.querySelector(link.getAttribute('href'));
            if (!section) return;
            setActiveLink(link);
            section.scrollIntoView({ behavior: 'smooth', block: 'start' });
            section.focus({ preventScroll: true });
        });
    });

    sectionsContainer.addEventListener('scroll', () => {
        const containerTop = sectionsContainer.getBoundingClientRect().top;
        const currentSection = [...sectionsContainer.querySelectorAll('.configuration-section')]
            .filter(section => section.getBoundingClientRect().top <= containerTop + 32)
            .pop() || sectionsContainer.querySelector('.configuration-section');
        const currentLink = links.find(link => link.getAttribute('href') === `#${currentSection?.id}`);
        if (currentLink) setActiveLink(currentLink);
    }, { passive: true });
}

function updateProviderVisibility() {
    const provider = document.getElementById('einvoice_provider')?.value || '';
    const iopole = document.getElementById('einvoice-provider-iopole');
    const qonto = document.getElementById('einvoice-provider-qonto');
    if (qonto) qonto.hidden = provider !== 'qonto';
    if (iopole) iopole.style.display = provider === 'iopole' ? 'block' : 'none';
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

        document.getElementById('einvoice_provider').value = config.provider || '';
        document.getElementById('iopole_client_id').value = credentials.client_id || '';
        const qonto = document.getElementById('einvoice-provider-qonto');
        if (qonto) {
            document.getElementById('qonto-login').value = credentials.login || '';
            const key = document.getElementById('qonto-key');
            key.value = '';
            key.placeholder = config.provider === 'qonto' && config.secretStored ? t('gestion', 'Secret stored — leave empty to keep it') : '';
            document.getElementById('qonto-bank').checked = credentials.bank_read === true;
            qonto.querySelectorAll('input').forEach(input => { input.disabled = !config.canConfigure; });
            renderQontoReads(qonto, config);
        }
        const secret = document.getElementById('iopole_client_secret');
        secret.value = '';
        secret.placeholder = config.secretStored ? t('gestion', 'Secret stored — leave empty to keep it') : '';
        for (const id of ['einvoice_provider', 'save_einvoice_provider', 'iopole_client_id', 'iopole_client_secret', 'iopole_customer_id', 'iopole_base_url', 'iopole_auth_url']) {
            document.getElementById(id).disabled = !config.canConfigure;
        }
        document.getElementById('iopole_customer_id').value = credentials.customer_id || '';
        document.getElementById('iopole_base_url').value = credentials.base_url || '';
        document.getElementById('iopole_auth_url').value = credentials.auth_url || '';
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
    const credentials = provider === 'iopole' ? {
        client_id: document.getElementById('iopole_client_id').value,
        client_secret: document.getElementById('iopole_client_secret').value,
        customer_id: document.getElementById('iopole_customer_id').value,
        base_url: document.getElementById('iopole_base_url').value,
        auth_url: document.getElementById('iopole_auth_url').value,
    } : provider === 'qonto' ? {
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
        document.getElementById('iopole_client_secret').value = '';
        document.getElementById('iopole_client_secret').placeholder = payload.secretStored ? t('gestion', 'Secret stored — leave empty to keep it') : '';
        await loadElectronicInvoiceProvider();
        if (status) status.textContent = payload.configured || provider === ''
            ? t('gestion', 'Saved')
            : t('gestion', 'Some required fields are missing');
    } catch (error) {
        if (status) status.textContent = error.message;
        console.error(error);
    }
}

function safeValue(value) {
    return value === null || value === undefined || value === "" ? "-" : value;
}

function loadConfigurationDT(response) {
    const data = parseConfigurationResponse(response);

    data.forEach(function (myresp) {
        const textFields = [
            'entreprise', 'nom', 'prenom', 'adresse', 'legal_one', 'legal_two',
            'telephone', 'mail', 'tva_default', 'facture_prefixe', 'city_name',
            'zip_code', 'vat_number', 'iban', 'logo_width', 'logo_header_width',
            'logo_footer_width', 'logo_height', 'logo_header_height', 'logo_footer_height'
        ];

        textFields.forEach((field) => {
            const element = document.getElementById(field);
            if (element) element.value = safeValue(myresp[field]);
        });

        setCurrencyList(myresp.devise, document.getElementById("currency"));
        setFormatList(myresp.format, document.getElementById("format"));

        document.getElementById("mentions_default").value = safeValue(myresp.mentions_default).replace(/\&amp;/g, "&");

        [...textFields, 'currency', 'format', 'mentions_default'].forEach(function (field) {
            const element = document.getElementById(field);
            if (element) element.setAttribute("data-id", myresp.id);
        });
    });
}
