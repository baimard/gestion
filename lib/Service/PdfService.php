<?php

namespace OCA\Gestion\Service;

require_once __DIR__ . '/../../vendor/autoload.php';

use Exception;
use Mpdf\Mpdf;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\AppFramework\Http\DataResponse;
use OCP\Mail\IMailer;

class PdfService {

	private IMailer $mailer;
	private FileService $fileService;
	private DataService $dataService;
	private FacturXService $facturXService;

	public function __construct(
		IMailer $mailer,
		FileService $fileService,
		DataService $dataService,
		FacturXService $facturXService,
		private TemplateService $templates
	) {
		$this->mailer = $mailer;
		$this->fileService = $fileService;
		$this->dataService = $dataService;
		$this->facturXService = $facturXService;
	}

	public function sendPDF(string $data, string $name, $subject, $body, $to, $Cc): DataResponse {
		try {

			$message = $this->mailer->createMessage();
			$message->setSubject($subject);
			$message->setTo((array) json_decode($to));

			$myrrCc = (array) json_decode($Cc);

			if (!empty($myrrCc[0])) {
				$message->setCc($myrrCc);
			}

			$message->setBody($body, 'text/html');

			$AttachementPDF = $this->mailer->createAttachment(
				$data,
				$name,
				"application/pdf"
			);

			$message->attach($AttachementPDF);

			$this->mailer->send($message);

			return new DataResponse("", 200, [
				'Content-Type' => 'application/json'
			]);

		} catch (Exception $e) {

			return new DataResponse(
				"Is your global mail server configured in Nextcloud ?",
				500,
				['Content-Type' => 'application/json']
			);
		}
	}

	public function savePDF($content, $folder, $name): void {
		$this->fileService->savePDF($content, $folder, $name);
	}

	public function generatePDF($html, $name, $folder) {

		try {

            $pdfContent = $this->renderPdf($html);

			$encoded = base64_encode($pdfContent);

			$this->savePDF($encoded, $folder, $name);

			return new DataDownloadResponse(
				$pdfContent,
				$name . '.pdf',
				'application/pdf'
			);

        } catch (\InvalidArgumentException $e) {
            return new DataResponse(['status' => 'error', 'message' => $e->getMessage()], 400);
		} catch (\Mpdf\MpdfException $e) {

			return new DataResponse([
				'status' => 'error',
				'message' => $e->getMessage()
			], 500);
		}
	}

	public function generateFacturX(
		string $name,
		string $folder,
		int $factureId
	) {

		try {

			$facturxPdfContent = $this->buildFacturX($factureId, true);
			if ($facturxPdfContent instanceof DataResponse) {
				return $facturxPdfContent;
			}

			$cleanName = html_entity_decode($name);

			$this->fileService->saveContent(
				$facturxPdfContent,
				$folder,
				$cleanName
			);

			return new DataDownloadResponse(
				$facturxPdfContent,
				$cleanName,
				'application/pdf'
			);

		} catch (Exception $e) {

			return new DataResponse([
				'status' => 'error',
				'message' => $e->getMessage(),
			], 500);
		}
	}

	public function generateFacturXml(
		int $factureId,
		string $name,
		string $folder
	) {

		try {

			$facturxXml = $this->buildFacturX($factureId, false);

			if ($facturxXml instanceof DataResponse) {
				return $facturxXml;
			}

			$xmlFileName = html_entity_decode($name);

			$this->fileService->saveContent(
				$facturxXml,
				$folder,
				$xmlFileName
			);

			return new DataDownloadResponse(
				$facturxXml,
				$xmlFileName,
				'application/xml'
			);

		} catch (Exception $e) {

			return new DataResponse([
				'status' => 'error',
				'message' => $e->getMessage(),
			], 500);
		}
	}

    /** Render an attachment exclusively from the document in the authorized company. */
    public function mailAttachment(string $table, int $id): array {
        $json = match ($table) {
            'devis' => $this->dataService->getOneDevis($id),
            'facture' => $this->dataService->getOneFacture($id),
            default => throw new \InvalidArgumentException('Invalid document type.'),
        };
        $document = json_decode($json, false, 512, JSON_THROW_ON_ERROR)[0] ?? null;
        if (!$document) throw new \DomainException('Document unavailable.');
        $company = json_decode($this->dataService->getConfiguration($document), false, 512, JSON_THROW_ON_ERROR)[0];
        $quote = $table === 'devis';
        $products = json_decode($this->dataService->getProduitsById($quote ? $id : $document->id_devis), false, 512, JSON_THROW_ON_ERROR);
        $totals = $this->facturXService->calculateTotals($products);
        $html = $this->templates->documentPrintHtml($quote ? 'quote' : 'invoice', $document, $company, $products, $totals);
        $l = \OCP\Util::getL10N('gestion');
        $number = preg_replace('~[[:cntrl:]/\\\\]+~u', '-', StoredText::decode((string)$document->num));
        return ['pdf' => $this->renderPdf($html), 'name' => ($quote ? $l->t('QUOTE') : $l->t('INVOICE')) . '_' . $number . '.pdf'];
    }

	public function renderPdf($html): string {
        $html = PdfHtmlPolicy::sanitize($html);

		$mpdf = new Mpdf([
			'mode' => 'utf-8',
			'format' => 'A4',
			'margin_top' => 10,
			'margin_bottom' => 10,
			'margin_left' => 10,
			'margin_right' => 10,
			'tempDir' => '/tmp',
		]);

		$css = file_get_contents(__DIR__ . '/../../css/pdf.css');

		$mpdf->WriteHTML($css, \Mpdf\HTMLParserMode::HEADER_CSS);
		$mpdf->WriteHTML($html, \Mpdf\HTMLParserMode::HTML_BODY);

		return $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);
	}

	public function buildFacturX(int $factureId, bool $includePdf): string|DataResponse {
		$factureRows = json_decode(
			$this->dataService->getOneFacture($factureId)
		);
		$configRows = json_decode(
			$this->dataService->getConfiguration($factureRows[0] ?? null)
		);

		if (empty($factureRows) || empty($configRows)) {
			return new DataResponse([
				'status' => 'error',
				'message' => 'Unable to find the invoice or configuration.',
			], 404);
		}

		$invoice = $factureRows[0];
        if (!BillingMode::allowsFacturX($invoice->billing_mode ?? null)) {
            return new DataResponse(['message' => 'Factur-X is unavailable for this document mode.'], 409);
        }
		$products = json_decode(
			$this->dataService->getProduitsById($invoice->id_devis), false, 512, JSON_THROW_ON_ERROR
		);

		$company = $configRows[0];
		$xml = $this->facturXService->buildXml($invoice, $company, $products);
		if (!$includePdf) {
			return $xml;
		}
		$totals = $this->facturXService->calculateTotals($products);
		$html = $this->templates->documentPrintHtml('invoice', $invoice, $company, $products, $totals);
		return $this->facturXService->generateFacturXPdf($this->renderPdf($html), $xml);
	}
}
