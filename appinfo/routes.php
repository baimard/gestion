<?php
return [
    'routes' => [
        ['name' => 'view#index', 'url' => '/', 'verb' => 'GET'],
        ['name' => 'view#devis', 'url' => '/devis', 'verb' => 'GET'],
        ['name' => 'view#facture', 'url' => '/facture', 'verb' => 'GET'],
        ['name' => 'view#produit', 'url' => '/produit', 'verb' => 'GET'],
        ['name' => 'configuration#config', 'url' => '/config', 'verb' => 'GET'],
        ['name' => 'configuration#isConfig', 'url' => '/isconfig', 'verb' => 'GET'],
        ['name' => 'documentTemplate#index', 'url' => '/templates', 'verb' => 'GET'],
        ['name' => 'documentTemplate#save', 'url' => '/templates/{type}', 'verb' => 'POST'],
        ['name' => 'announcement#acknowledge', 'url' => '/announcements/acknowledge', 'verb' => 'POST'],
        ['name' => 'view#electronicInvoices', 'url' => '/bank/electronic-invoices', 'verb' => 'GET'],
        ['name' => 'view#bankTransactions', 'url' => '/bank/bank-transactions', 'verb' => 'GET'],
        ['name' => 'view#statistique', 'url' => '/statistique', 'verb' => 'GET'],
        ['name' => 'view#legalnotice', 'url' => '/legalnotice', 'verb' => 'GET'],
        ['name' => 'view#support', 'url' => '/support', 'verb' => 'GET'],
        ['name' => 'view#releaseNotes', 'url' => '/release-notes', 'verb' => 'GET'],
        ['name' => 'view#help', 'url' => '/help', 'verb' => 'GET'],
        ['name' => 'view#billingGuide', 'url' => '/legalnotice/modes/{mode}', 'verb' => 'GET', 'requirements' => ['mode' => 'global|france|canada']],
        ['name' => 'view#france', 'url' => '/legalnotice/france', 'verb' => 'GET'],

        ['name' => 'client#getClients', 'url' => '/getClients', 'verb' => 'PROPFIND'],
        ['name' => 'client#getClient', 'url' => '/client', 'verb' => 'POST'],
        ['name' => 'client#getClientbyiddevis', 'url' => '/clientbyiddevis', 'verb' => 'POST'],
        ['name' => 'configuration#getConfiguration', 'url' => '/getConfiguration', 'verb' => 'PROPFIND'],
        ['name' => 'crud#update', 'url' => '/update', 'verb' => 'POST'],
        ['name' => 'configuration#updateConfiguration', 'url' => '/updateConfiguration', 'verb' => 'POST'],
        ['name' => 'senderProfile#save', 'url' => '/sender-profiles', 'verb' => 'POST'],
        ['name' => 'companyLogo#save', 'url' => '/company-logo', 'verb' => 'POST'],
        ['name' => 'senderProfile#select', 'url' => '/devis/{quote}/sender-profile', 'verb' => 'POST'],
        ['name' => 'client#insertClient', 'url' => '/client/insert', 'verb' => 'POST'],
        ['name' => 'client#contacts', 'url' => '/client/contacts', 'verb' => 'GET'],
        ['name' => 'client#importContact', 'url' => '/client/import-contact', 'verb' => 'POST'],

        ['name' => 'devis#getDevis', 'url' => '/getDevis', 'verb' => 'PROPFIND'],
        ['name' => 'devis#devisshow', 'url' => '/devis/{numdevis}/show', 'verb' => 'GET'],
        ['name' => 'devis#insertDevis', 'url' => '/devis/insert', 'verb' => 'POST'],
        ['name' => 'devis#insertProduitDevis', 'url' => '/insertProduitDevis', 'verb' => 'POST'],

        ['name' => 'facture#getFactures', 'url' => '/getFactures', 'verb' => 'PROPFIND'],
        ['name' => 'facture#factureshow', 'url' => '/facture/{numfacture}/show', 'verb' => 'GET'],
        ['name' => 'facture#insertFacture', 'url' => '/facture/insert', 'verb' => 'POST'],

        ['name' => 'produit#getProduits', 'url' => '/getProduits', 'verb' => 'PROPFIND'],
        ['name' => 'produit#getProduitsById', 'url' => '/getProduitsById', 'verb' => 'POST'],
        ['name' => 'produit#insertProduit', 'url' => '/produit/insert', 'verb' => 'POST'],
        ['name' => 'produit#getVatExemptionReasons', 'url' => '/vat-exemption-reasons', 'verb' => 'GET'],
        ['name' => 'produit#updateVatExemptionReason', 'url' => '/produit/{id}/vat-exemption', 'verb' => 'POST'],

        ['name' => 'crud#duplicate', 'url' => '/duplicate', 'verb' => 'PUT'],
        ['name' => 'crud#delete', 'url' => '/delete', 'verb' => 'DELETE'],
        ['name' => 'crud#drop', 'url' => '/drop', 'verb' => 'POST'],
        ['name' => 'crud#reorderProducts', 'url' => '/reorder-products', 'verb' => 'POST'],

        ['name' => 'stats#getStats', 'url' => '/getStats', 'verb' => 'PROPFIND'],
        ['name' => 'stats#getAnnualTurnoverPerMonthNoVat', 'url' => '/getAnnualTurnoverPerMonthNoVat', 'verb' => 'PROPFIND'],

        ['name' => 'pdf#sendPDF', 'url' => '/sendPDF', 'verb' => 'POST'],
        ['name' => 'pdf#personalMailStatus', 'url' => '/personal-mail/status', 'verb' => 'GET'],
        ['name' => 'pdf#sendPersonalMail', 'url' => '/personal-mail/send', 'verb' => 'POST'],
        ['name' => 'pdf#savePDF', 'url' => '/savePDF', 'verb' => 'POST'],

        ['name' => 'globalBackup#download', 'url' => '/admin/backup', 'verb' => 'POST'],
        ['name' => 'globalBackup#restore', 'url' => '/admin/restore', 'verb' => 'POST'],
        ['name' => 'tablePreferences#save', 'url' => '/table-preferences', 'verb' => 'POST'],
        ['name' => 'admin#backup', 'url' => '/backup', 'verb' => 'POST'],
        ['name' => 'admin#restore', 'url' => '/restore', 'verb' => 'POST'],
        ['name' => 'crud#lockDocument', 'url' => '/documents/lock', 'verb' => 'POST'],
        ['name' => 'crud#history', 'url' => '/history', 'verb' => 'GET'],

        ['name' => 'crud#previewQuoteCopy', 'url' => '/quotes/copy-preview', 'verb' => 'POST'],
        ['name' => 'company#saveTax', 'url' => '/company/taxes', 'verb' => 'POST'],
        ['name' => 'crud#selectTaxes', 'url' => '/documents/taxes', 'verb' => 'POST'],
        ['name' => 'company#billingMode', 'url' => '/company/billing-mode', 'verb' => 'POST'],
        ['name' => 'company#createCompany', 'url' => '/createCompany', 'verb' => 'PUT'],
        ['name' => 'company#deleteCompany', 'url' => '/deleteCompany', 'verb' => 'DELETE'],
        ['name' => 'company#setCurrentCompany', 'url' => '/updateSession', 'verb' => 'POST'],
        ['name' => 'company#addShareUser', 'url' => '/addShareUser', 'verb' => 'POST'],
        ['name' => 'company#delShareUser', 'url' => '/delShareUser', 'verb' => 'DELETE'],

        ['name' => 'pdf#generatePDF', 'url' => '/generatePDF', 'verb' => 'POST'],

        // Extensible electronic invoice provider configuration
        ['name' => 'electronicInvoiceProvider#getConfiguration', 'url' => '/einvoice/provider', 'verb' => 'GET'],
        ['name' => 'electronicInvoiceProvider#saveConfiguration', 'url' => '/einvoice/provider', 'verb' => 'POST'],

        // FACTUR-X generation remains available without a provider
        ['name' => 'pdf#generateFacturX', 'url' => '/generateFacturX', 'verb' => 'POST'],
        ['name' => 'pdf#generateFacturXml', 'url' => '/generateFacturXml', 'verb' => 'POST'],
        ['name' => 'qonto#send', 'url' => '/qonto/{company}/send', 'verb' => 'POST'],
        ['name' => 'qonto#status', 'url' => '/qonto/{company}/status', 'verb' => 'GET'],
        ['name' => 'qonto#suppliers', 'url' => '/qonto/{company}/suppliers', 'verb' => 'GET'],
        ['name' => 'qonto#attachment', 'url' => '/qonto/{company}/attachment', 'verb' => 'GET'],
        ['name' => 'qonto#accounts', 'url' => '/qonto/{company}/accounts', 'verb' => 'GET'],
        ['name' => 'qonto#transactions', 'url' => '/qonto/{company}/transactions', 'verb' => 'GET'],
    ]
];
