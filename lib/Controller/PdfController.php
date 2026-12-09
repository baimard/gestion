<?php
namespace OCA\Gestion\Controller;

use OCA\Gestion\Service\PdfService;
use OCA\Gestion\Service\DataService;
use OCA\Gestion\Service\PersonalMailService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\UseSession;
use OCP\IRequest;

class PdfController extends Controller {
	private PdfService $pdfService;

	public function __construct($AppName, IRequest $request, PdfService $pdfService, PersonalMailService $personalMailService, private DataService $dataService) {
		parent::__construct($AppName, $request);
		$this->pdfService = $pdfService;
		$this->personalMailService = $personalMailService;
	}

	private PersonalMailService $personalMailService;

	#[NoAdminRequired]
	#[UseSession]
	public function personalMailStatus(): DataResponse {
		return new DataResponse($this->personalMailService->getStatus());
	}

	#[NoAdminRequired]
	#[UseSession]
	public function sendPersonalMail(string $subject, string $body, string $to, string $table, int $documentId): DataResponse {
        $documentLocked = false;
		try {
            $documentLocked = $this->dataService->prepareDocumentForSending($table, $documentId);
			$attachment = $this->pdfService->mailAttachment($table, $documentId);
			$this->personalMailService->sendPdf(
				$attachment['pdf'],
				$attachment['name'],
				$subject,
				$body,
				$to,
			);
			return new DataResponse(['status' => 'success', 'documentLocked' => $documentLocked]);
		} catch (\InvalidArgumentException | \DomainException $e) {
			return new DataResponse(['status' => 'error', 'message' => $e->getMessage(), 'documentLocked' => $documentLocked], 400);
		} catch (\Throwable) {
			$message = \OCP\Util::getL10N('gestion')->t('The operation could not be completed.');
			return new DataResponse(['status' => 'error', 'message' => $message, 'documentLocked' => $documentLocked], 502);
		}
	}

	/**
	 * @NoAdminRequired
	 * @param string $subject
	 * @param string $body
	 * @param string $to
	 * @param string $Cc
	 * @UseSession
	 */
	#[UseSession]
	public function sendPDF($subject, $body, $to, $Cc, string $table, int $documentId) {
        $this->dataService->prepareDocumentForSending($table, $documentId);
		$attachment = $this->pdfService->mailAttachment($table, $documentId);
		return $this->pdfService->sendPDF($attachment['pdf'], $attachment['name'], $subject, $body, $to, $Cc);
	}

	/**
	 * @NoAdminRequired
	 * @UseSession
	 * @param string $html
	 * @param string $name
	 * @param string $folder
	 * @return void
	 */
	#[UseSession]
	public function generatePDF($html, $name, $folder) {
		return $this->pdfService->generatePDF($html, $name, $folder);
	}

	/**
	 * @NoAdminRequired
	 * @UseSession
	 *
	 * @param string $name
	 * @param string $folder
	 * @param int $factureId
	 */
	#[UseSession]
	public function generateFacturX(string $name, string $folder, int $factureId) {
		return $this->pdfService->generateFacturX($name, $folder, $factureId);
	}

	/**
	 * @NoAdminRequired
	 * @UseSession
	 *
	 * @param int $factureId
	 * @param string $name
	 * @param string $folder
	 */
	#[UseSession]
	public function generateFacturXml(int $factureId, string $name, string $folder) {
		return $this->pdfService->generateFacturXml($factureId, $name, $folder);
	}

}
