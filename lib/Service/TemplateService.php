<?php
namespace OCA\Gestion\Service;

use OCA\Gestion\Db\Bdd;
use OCP\App\IAppManager;
use OCP\AppFramework\Http\ContentSecurityPolicy;
use OCP\AppFramework\Http\TemplateResponse;

class TemplateService {
	private $userId;
	private IAppManager $appManager;
	private CompanyService $companyService;
	private DataService $dataService;
	private FileService $fileService;
	private NavigationService $navigationService;
	private ContentSecurityPolicy $csp;

	public function __construct(
		$UserId,
		IAppManager $appManager,
		CompanyService $companyService,
		DataService $dataService,
		FileService $fileService,
		NavigationService $navigationService,
		ContentSecurityPolicy $csp,
        private AnnouncementService $announcementService,
        private Bdd $db,
        private DocumentTemplateService $documentTemplateService,
        private TablePreferences $tablePreferences,
	) {
		$this->userId = $UserId;
		$this->appManager = $appManager;
		$this->companyService = $companyService;
		$this->dataService = $dataService;
		$this->fileService = $fileService;
		$this->navigationService = $navigationService;
		$this->csp = $csp;
	}

	private function baseParams(): array {
		$companies = $this->companyService->getCompaniesList();
        $current = $this->companyService->getCurrentCompany();
        $company = array_column($companies, null, 'id')[$current] ?? [];
        $qontoOwner = ($company['billing_mode'] ?? '') === 'france' && $this->companyService->ownsCompany((int)$current);
        $config = $qontoOwner ? json_decode($this->db->getConfiguration((int)$current), true, 512, JSON_THROW_ON_ERROR)[0] : [];
        return [
            'companyMode' => $company['billing_mode'] ?? 'global',
            'tablePreferences' => $this->tablePreferences->read((int)$current, $company['billing_mode'] ?? 'global', $qontoOwner && !empty($config['qonto_bank_read'])),
            'qontoOwner' => $qontoOwner,
            'qontoConfigured' => !empty($config['qonto_configured']),
            'qontoBankRead' => !empty($config['qonto_bank_read']),
			'path' => $this->userId,
			'appVersion' => $this->appManager->getAppVersion('gestion'),
            'announcementVersion' => $this->announcementService->pendingVersion(),
			'url' => $this->navigationService->getNavigationLink(),
			'CompaniesList' => $companies,
			'CurrentCompany' => $current,
		];
	}

	public function page($template): TemplateResponse {
		$params = $this->baseParams();
        if (empty($params['CurrentCompany'])) return $this->config();
        if ($template === 'produit' && CompanyTaxes::supported($params['companyMode'])) {
            $params['taxCatalog'] = $this->db->getTaxCatalog((int)$params['CurrentCompany']);
        }
        return new TemplateResponse('gestion', $template, $params);
	}

	public function information(string $page, array $params = []): TemplateResponse {
		return new TemplateResponse('gestion', 'information', array_merge(['page' => $page], $this->baseParams(), $params));
	}

	public function config(): TemplateResponse {
        $params = $this->baseParams();
        $company = (int)$params['CurrentCompany'];
        $canManageProfiles = $company > 0 && $this->companyService->ownsCompany($company);

		$response = new TemplateResponse('gestion', 'configuration', array_merge(
			$params,
			[
                'shareUsers' => $this->companyService->getShareUsers(),
                'taxCatalog' => $canManageProfiles && CompanyTaxes::supported($params['companyMode']) ? $this->db->getTaxCatalog($company) : [],
                'quebecDefault' => $company ? $this->db->requireRecord('configuration', $company, $company)['quebec_tax'] : 'both',
                'canManageSenderProfiles' => $canManageProfiles,
                'senderProfiles' => $canManageProfiles ? $this->db->getSenderProfiles($company) : [],
            ]
		));

		$response->setContentSecurityPolicy($this->csp);
		return $response;
	}

	public function bankPage(string $section): TemplateResponse {
        $params = $this->baseParams();
        if (!$params['qontoOwner']) {
            return $this->config();
        }
        return new TemplateResponse('gestion', 'information', $params + [
            'page' => 'content/qonto',
            'section' => $section,
        ]);
    }

    public function documentTemplates(): TemplateResponse {
        $params = $this->baseParams();
        if (empty($params['CurrentCompany'])) return $this->config();
		$response = new TemplateResponse('gestion', 'document_templates', array_merge(
			$params,
			$this->documentTemplateService->pageData()
		));
		$response->setContentSecurityPolicy($this->csp);
		return $response;
	}

	public function devisshow($numdevis): TemplateResponse {
		$devis = json_decode($this->dataService->getOneDevis($numdevis));
		$produits = $this->dataService->getProduitsById($numdevis);

		return new TemplateResponse('gestion', 'devisshow', array_merge([
			'documentMode' => $devis[0]->billing_mode ?? 'global',
            'taxCatalog' => CompanyTaxes::supported($devis[0]->billing_mode ?? '') && empty($devis[0]->locked)
                ? $this->db->getTaxCatalog((int)$this->companyService->getCurrentCompany()) : [],
            'configuration' => $this->dataService->getConfiguration($devis[0] ?? null),
			'devis' => $devis,
			'produit' => json_decode($produits),
			'documentTemplate' => $this->documentTemplateService->forDocument('quote'),
		], $this->documentSender($devis[0]->sender_profile ?? '', true), $this->baseParams()));
	}

	public function factureshow($numfacture): TemplateResponse {
		$facture = json_decode($this->dataService->getOneFacture($numfacture));

		return new TemplateResponse('gestion', 'factureshow', array_merge([
			'canUseQonto' => $this->companyService->ownsCompany((int)$this->companyService->getCurrentCompany()),
            'documentMode' => $facture[0]->billing_mode ?? 'global',
            'configuration' => $this->dataService->getConfiguration($facture[0] ?? null),
			'facture' => $facture,
			'documentTemplate' => $this->documentTemplateService->forDocument('invoice'),
		], $this->documentSender($facture[0]->sender_profile ?? '', false), $this->baseParams()));
	}

    public function documentPrintHtml(string $kind, object $document, object $company, array $products, array $totals): string {
        $params = array_merge($this->documentSender($document->sender_profile ?? '', false), [
            'documentKind' => $kind,
            'documentTemplate' => $this->documentTemplateService->forDocument($kind),
            'configuration' => json_encode([$company], JSON_THROW_ON_ERROR),
            ($kind === 'quote' ? 'devis' : 'facture') => [$document],
            'printInvoice' => $document,
            'documentMode' => $document->billing_mode ?? 'global',
            'printRows' => InvoicePrintRows::fromInvoice($company, $products, $totals, $document->billing_mode ?? 'global'),
        ]);
        $response = new TemplateResponse('gestion', 'content/document_layout', $params, TemplateResponse::RENDER_AS_BLANK);
        return '<div id="PDFcontent" class="gestion-document-custom">' . $response->render() . '</div>';
    }

    private function documentSender(string $id, bool $showChoices): array {
        $company = (int)$this->companyService->getCurrentCompany();
        $profiles = $showChoices || $id !== '' ? $this->db->getSenderProfiles($company) : [];
        $profile = $profiles[$id] ?? [];
        $logo = $profile['logo'] ?? '';
        $useCompanyLogos = $logo === '' && empty($profile['hide_company_logos']);
        $owner = $useCompanyLogos && $company > 0 ? $this->db->requireRecord('configuration', $company, $company)['id_nextcloud'] : null;
        return [
            'senderProfileId' => $id,
            'senderProfile' => $profile,
            'senderChoices' => $showChoices ? array_map(static fn (array $entry): string => $entry['label'], $profiles) : [],
            'logo' => $useCompanyLogos ? $this->fileService->getLogo($company . 'logo.png', $owner) : ($logo ?: 'nothing'),
            'logo_header' => $useCompanyLogos ? $this->fileService->getLogo($company . 'logo_header.png', $owner) : 'nothing',
            'logo_footer' => $useCompanyLogos ? $this->fileService->getLogo($company . 'logo_footer.png', $owner) : 'nothing',
        ];
    }
}
