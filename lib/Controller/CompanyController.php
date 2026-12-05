<?php
namespace OCA\Gestion\Controller;

use OCA\Gestion\Service\CompanyService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\UseSession;
use OCP\IRequest;

class CompanyController extends Controller {
    #[\OCP\AppFramework\Http\Attribute\NoAdminRequired]
    #[UseSession]
    public function billingMode(int $company, string $mode, string $tax = 'both'): \OCP\AppFramework\Http\DataResponse {
        try {
            $this->companyService->setBillingMode($company, $mode, $tax);
            return new \OCP\AppFramework\Http\DataResponse(['saved' => true]);
        } catch (\DomainException $e) {
            return new \OCP\AppFramework\Http\DataResponse(['message' => $e->getMessage()], 409);
        } catch (\InvalidArgumentException $e) {
            return new \OCP\AppFramework\Http\DataResponse(['message' => $e->getMessage()], 400);
        }
    }

    #[\OCP\AppFramework\Http\Attribute\NoAdminRequired]
    #[UseSession]
    public function saveTax(int $company, string $id = '', string $name = '', string $rate = '', bool $remove = false): \OCP\AppFramework\Http\DataResponse {
        try {
            return new \OCP\AppFramework\Http\DataResponse(['id' => $this->companyService->saveCompanyTax($company, $id, $name, $rate, $remove)]);
        } catch (\DomainException $e) {
            return new \OCP\AppFramework\Http\DataResponse(['message' => $e->getMessage()], 409);
        } catch (\InvalidArgumentException $e) {
            return new \OCP\AppFramework\Http\DataResponse(['message' => $e->getMessage()], 400);
        }
    }

    private CompanyService $companyService;

	public function __construct($AppName, IRequest $request, CompanyService $companyService) {
		parent::__construct($AppName, $request);
		$this->companyService = $companyService;
	}

	/**
	 * @NoAdminRequired
	 * @UseSession
	 */
	#[UseSession]
	public function createCompany(string $mode = 'global') {
        try {
            return new \OCP\AppFramework\Http\DataResponse(['id' => $this->companyService->createCompany($mode)]);
        } catch (\InvalidArgumentException $e) {
            return new \OCP\AppFramework\Http\DataResponse(['message' => $e->getMessage()], 400);
        }
	}

	/**
	 * @NoAdminRequired
	 * @UseSession
	 */
	#[UseSession]
	public function deleteCompany() {
		try { return $this->companyService->deleteCompany(); }
        catch (\DomainException $e) { return new \OCP\AppFramework\Http\DataResponse(['message' => $e->getMessage()], 409); }
	}

	/**
	 * @NoAdminRequired
	 * @UseSession
	 * @param string $companyID
	 */
	#[UseSession]
	public function setCurrentCompany($companyID) {
		$this->companyService->setCurrentCompany($companyID);
	}

	/**
	 * @NoAdminRequired
	 * @param string $email
	 * @UseSession
	 */
	#[UseSession]
	public function addShareUser($email) {
		return $this->companyService->addShareUser($email);
	}

	/**
	 * @NoAdminRequired
	 * @param string $uid
	 * @UseSession
	 */
	#[UseSession]
	public function delShareUser($uid) {
		return $this->companyService->delShareUser($uid);
	}
}
