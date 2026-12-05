<?php
namespace OCA\Gestion\Controller;

use OCA\Gestion\Service\TemplateService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\UseSession;
use OCP\IRequest;

class ViewController extends Controller {
	private TemplateService $templateService;

	public function __construct($AppName, IRequest $request, TemplateService $templateService) {
		parent::__construct($AppName, $request);
		$this->templateService = $templateService;
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 * @UseSession
	 */
	#[UseSession]
	public function index() {
		return $this->templateService->page('index');
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 * @UseSession
	 */
	#[UseSession]
	public function devis() {
		return $this->templateService->page('devis');
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 * @UseSession
	 */
	#[UseSession]
	public function facture() {
		return $this->templateService->page('facture');
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 * @UseSession
	 */
	#[UseSession]
	public function produit() {
		return $this->templateService->page('produit');
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 * @UseSession
	 */
	#[UseSession]
	public function statistique() {
		return $this->templateService->page('statistique');
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 * @UseSession
	 */
	#[UseSession]
	public function legalnotice($page = null) {
		return $this->templateService->information('content/legalnotice');
	}

	#[NoAdminRequired, NoCSRFRequired, UseSession]
	public function billingGuide(string $mode) {
		\OCA\Gestion\Service\BillingMode::check($mode);
		return $this->templateService->information('legalnotice/guide', ['guideMode' => $mode]);
	}

	#[NoAdminRequired, NoCSRFRequired, UseSession]
	public function support() {
		return $this->templateService->information('content/support');
	}

	#[NoAdminRequired, NoCSRFRequired, UseSession]
	public function releaseNotes() {
		return $this->templateService->information('content/release_notes');
	}

	#[NoAdminRequired, NoCSRFRequired, UseSession]
	public function help() {
		return $this->templateService->information('content/help');
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 * @UseSession
	 */
	#[UseSession]
	public function france() {
		return $this->templateService->information('legalnotice/france');
	}
    #[NoAdminRequired, NoCSRFRequired, UseSession]
    public function electronicInvoices() {
        return $this->templateService->bankPage('electronicInvoices');
    }
    #[NoAdminRequired, NoCSRFRequired, UseSession]
    public function bankTransactions() {
        return $this->templateService->bankPage('bankTransactions');
    }
    #[NoAdminRequired, NoCSRFRequired, UseSession]
    public function bankStatements() {
        return $this->templateService->bankPage('bankStatements');
    }
}
