<?php
namespace OCA\Gestion\Controller;

use OCA\Gestion\Service\BillingMode;
use OCA\Gestion\Service\CompanyService;
use OCA\Gestion\Service\ElectronicInvoiceIdentifiers;
use OCA\Gestion\Service\DataService;
use OCA\Gestion\Service\StoredText;
use OCA\Gestion\Service\TemplateService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\UseSession;
use OCP\IRequest;

class ConfigurationController extends Controller {
	private TemplateService $templateService;
	private DataService $dataService;
	private CompanyService $companyService;

	public function __construct($AppName, IRequest $request, TemplateService $templateService, DataService $dataService, CompanyService $companyService) {
		parent::__construct($AppName, $request);
		$this->templateService = $templateService;
		$this->dataService = $dataService;
		$this->companyService = $companyService;
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 * @UseSession
	 */
	#[UseSession]
	public function config() {
		return $this->templateService->config();
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 * @UseSession
	 */
	#[UseSession]
	public function isConfig() {
		return $this->companyService->isConfig();
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 * @UseSession
	 */
	#[UseSession]
	public function getConfiguration() {
		$rows = json_decode($this->dataService->getConfiguration(), true, 512, JSON_THROW_ON_ERROR);
		// The settings form expects plain text for human-readable fields.
		foreach ($rows as &$row) {
			foreach (['entreprise', 'nom', 'prenom', 'adresse', 'legal_one', 'legal_two', 'telephone',
				'mail', 'facture_prefixe', 'city_name', 'zip_code', 'vat_number', 'iban', 'mentions_default'] as $field) {
				if (isset($row[$field])) {
					$row[$field] = $field === 'mentions_default'
						? StoredText::multiline((string)$row[$field])
						: StoredText::decode((string)$row[$field]);
				}
			}
			if (BillingMode::allowsFacturX($row['billing_mode'] ?? null)) {
				foreach (['legal_one' => 'SIRET', 'legal_two' => 'SIREN'] as $field => $label) {
					$digits = ElectronicInvoiceIdentifiers::fieldDigits((string)($row[$field] ?? ''), $label);
					if ($digits !== '') $row[$field] = $digits;
				}
			}
		}
		return json_encode($rows, JSON_THROW_ON_ERROR);
	}

	/**
	 * @NoAdminRequired
	 * @param string $column
	 * @param string $data
	 * @UseSession
	 */
	#[UseSession]
	public function updateConfiguration($column, $data, ?int $id = null) {
		try { return $this->dataService->updateConfiguration($column, $data, $id); }
        catch (\DomainException $e) { return new \OCP\AppFramework\Http\DataResponse(['message' => $e->getMessage()], $e->getCode() === 403 ? 403 : 409); }
        catch (\InvalidArgumentException $e) { return new \OCP\AppFramework\Http\DataResponse(['message' => $e->getMessage()], 400); }
	}
}
