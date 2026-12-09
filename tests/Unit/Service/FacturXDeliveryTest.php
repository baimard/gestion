<?php

namespace OCA\Gestion\Tests\Unit\Service;

use Atgp\FacturX\Reader;
use OCA\Gestion\Db\Bdd;
use OCA\Gestion\Service\AnnouncementService;
use OCA\Gestion\Service\CompanyService;
use OCA\Gestion\Service\DataService;
use OCA\Gestion\Service\DocumentTemplateService;
use OCA\Gestion\Service\FacturXService;
use OCA\Gestion\Service\FileService;
use OCA\Gestion\Service\NavigationService;
use OCA\Gestion\Service\PdfService;
use OCA\Gestion\Service\TemplateService;
use OCP\App\IAppManager;
use OCP\AppFramework\Http\ContentSecurityPolicy;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\IL10N;
use OCP\Mail\IMailer;
use PHPUnit\Framework\TestCase;
use Smalot\PdfParser\Parser;

class FacturXDeliveryTest extends TestCase {
    public function testGeneratedPdfIsSavedAndDownloadedWithIdenticalBytes(): void {
        $files = $this->createMock(FileService::class);
        $saved = null;
        $files->expects(self::once())->method('saveContent')
            ->with(self::stringStartsWith('%PDF-'), '/exports/', 'quote.pdf')
            ->willReturnCallback(static function (string $content) use (&$saved): void { $saved = $content; });
        $service = new PdfService($this->createMock(IMailer::class), $files, $this->createMock(DataService::class),
            new FacturXService(), $this->createMock(TemplateService::class));
        $response = $service->generatePDF('<p>Quote</p>', 'quote.pdf', '/exports/');
        self::assertInstanceOf(DataDownloadResponse::class, $response);
        self::assertSame($saved, $response->render());
    }

    /** @dataProvider issuerLayouts */
    public function testSavedInvoiceAppearsInThePdfAndEmbeddedXml(bool $customFooter): void {
        $invoice = ['billing_mode' => 'france', 'id' => 17, 'id_devis' => 9, 'num' => 'INV-17', 'dnum' => 'Q-9', 'version' => '1',
            'entreprise' => 'Customer Test', 'date' => '2026-11-21', 'date_paiement' => '2026-12-21',
            'type_paiement' => '58', 'comment' => 'Invoice comment',
            'legal_one' => '55210055400013', 'company_identification' => '552100554'];
        $company = ['entreprise' => 'Seller Test', 'devise' => 'USD', 'format' => 'en-US', 'adresse' => '123 Test St',
            'legal_one' => '30326504500018', 'legal_two' => '303265045', 'mentions_default' => 'Legal notice',
            'iban' => 'FR76 3000 1000 0000 0000 0000 123'];
        $lines = [['reference' => 'REF', 'description' => 'Saved product &amp; service', 'comment' => '', 'prix_unitaire' => 50,
            'quantite' => 2, 'discount' => 10, 'vat' => 20]];
        $data = $this->createMock(DataService::class);
        $data->expects($this->once())->method('getOneFacture')->with(17)->willReturn(json_encode([$invoice]));
        $data->expects($this->once())->method('getConfiguration')->willReturn(json_encode([$company]));
        $data->expects($this->once())->method('getProduitsById')->with(9)->willReturn(json_encode($lines));
        $layout = $customFooter ? [['id' => 'issuer_details', 'fields' => ['address' => false, 'iban' => true]]] : [];
        $service = $this->pdfService($data, $layout);
        $response = $service->generateFacturX('INV-17.pdf', '/', 17);
        self::assertInstanceOf(DataDownloadResponse::class, $response);
        $pdf = $response->render();
        $text = preg_replace('/\s+/u', ' ', (new Parser())->parseContent($pdf)->getText());
        $xml = (new Reader())->extractXML($pdf, false);
        foreach (['INV-17', 'Customer Test', 'Saved product', '108.00'] as $field) {
            self::assertStringContainsString($field, $text);
            self::assertStringContainsString($field, $xml);
        }
        foreach (['SIRET : 30326504500018', 'SIREN : 303265045'] as $label) self::assertStringContainsString($label, $text);
        self::assertSame($customFooter ? 1 : 2, substr_count($text, '123 Test St'));
        self::assertSame($customFooter ? 1 : 0, substr_count($text, $company['iban']));
        self::assertStringContainsString('123 Test St', $xml);
        self::assertStringContainsString(str_replace(' ', '', $company['iban']), $xml);
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($xml));
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('ram', 'urn:un:unece:uncefact:data:standard:ReusableAggregateBusinessInformationEntity:100');
        foreach (['Seller' => ['30326504500018','303265045'], 'Buyer' => ['55210055400013','552100554']] as $party => [$siret, $siren]) {
            $path = '//ram:' . $party . 'TradeParty';
            self::assertSame($siret, $xpath->evaluate('string(' . $path . '/ram:GlobalID[@schemeID="0009"])'));
            self::assertSame($siren, $xpath->evaluate('string(' . $path . '/ram:SpecifiedLegalOrganization/ram:ID[@schemeID="0002"])'));
        }
        self::assertStringContainsString('Saved product & service', $text);
        self::assertStringContainsString('Saved product &amp; service</ram:Name>', $xml);
        self::assertStringContainsString('<ram:InvoiceCurrencyCode>USD</ram:InvoiceCurrencyCode>', $xml);
    }

    public static function issuerLayouts(): array {
        return ['default footer' => [false], 'custom footer with IBAN' => [true]];
    }

    /** @dataProvider mailDocuments */
    public function testMailAttachmentUsesTheSavedDocumentAndItsTaxes(string $table, string $mode, string $total): void {
        $document = ['num'=>'Stored-017', 'devisid'=>9, 'id_devis'=>9, 'dnum'=>'Q-9', 'version'=>'1', 'delay'=>'',
            'billing_mode'=>$mode, 'locked'=>1, 'type_paiement'=>'30', 'entreprise'=>'Saved customer',
            'date'=>'2026-12-01', 'date_paiement'=>'2026-12-31','comment'=>'Saved comment'];
        $line = ['reference'=>'REF','description'=>'Saved service','comment'=>'','quantite'=>1,'prix_unitaire'=>100,
            'discount'=>0,'vat'=>20,'custom_taxes'=>[['id'=>'fixture','name'=>'Local levy','rate'=>'3','cents'=>300]]];
        if ($mode === 'canada') $line['tax_detail'] = ['treatment'=>'both','net'=>10000,'taxes'=>[
            ['name'=>'GST','rate'=>5000,'cents'=>500], ['name'=>'QST','rate'=>9975,'cents'=>998]]];
        $data = $this->createMock(DataService::class);
        $data->expects(self::once())->method($table === 'devis' ? 'getOneDevis' : 'getOneFacture')->with(9)->willReturn(json_encode([$document]));
        $data->method('getConfiguration')->willReturn('[{"entreprise":"Seller","devise":"CAD","format":"en-CA","legal_one":"","legal_two":""}]');
        $data->expects(self::once())->method('getProduitsById')->with(9)->willReturn(json_encode([$line]));
        $attachment = $this->pdfService($data)->mailAttachment($table, 9);
        self::assertStringEndsWith('_Stored-017.pdf', $attachment['name']);
        $text = preg_replace('/\s+/u', ' ', (new Parser())->parseContent($attachment['pdf'])->getText());
        foreach (['Stored-017','Saved customer','Saved service','Local levy',$total] as $expected) self::assertStringContainsString($expected, $text);
    }

    public static function mailDocuments(): array {
        return [['facture','canada','117.98'], ['devis','global','123.00']];
    }

    private function pdfService(DataService $data, array $invoiceLayout = []): PdfService {
        $files = $this->createMock(FileService::class);
        $db = $this->createMock(Bdd::class);
        $companies = $this->createMock(CompanyService::class);
        if ($invoiceLayout !== []) {
            $companies->method('getCurrentCompany')->willReturn(1);
            $db->method('getDocumentTemplateConfiguration')->with(1)->willReturn([
                'invoice_template_layout' => json_encode(\OCA\Gestion\Service\DocumentTemplatePolicy::normalizeLayout('invoice', $invoiceLayout), JSON_THROW_ON_ERROR),
            ]);
            $db->method('requireRecord')->willReturn(['id_nextcloud' => 'tester']);
        }
        $templates = new TemplateService('tester', $this->createMock(IAppManager::class), $companies, $data, $files,
            $this->createMock(NavigationService::class), new ContentSecurityPolicy(),
            $this->createMock(AnnouncementService::class), $db,
            new DocumentTemplateService($db, $companies, $this->createMock(IL10N::class)),
            new \OCA\Gestion\Service\TablePreferences($this->createMock(\OCP\IConfig::class), 'tester'));
        return new PdfService($this->createMock(IMailer::class), $files, $data, new FacturXService(), $templates);
    }
}
