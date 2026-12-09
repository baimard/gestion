<?php
declare(strict_types=1);

namespace OCA\Gestion\Tests\Unit\Service;

use OCA\Gestion\Service\{DataService, FacturXService, FileService, PdfService, TemplateService};
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\Files\{Folder, IRootFolder};
use OCP\Mail\IMailer;
use PHPUnit\Framework\TestCase;

final class DocumentExportPathTest extends TestCase {
    public function testPdfAndDownloadUseOneFilenameWithinSelectedFolder(): void {
        $home = $this->createMock(Folder::class);
        $destination = $this->createMock(Folder::class);
        $home->expects(self::once())->method('get')->with('Dossiers & devis/2026')->willReturn($destination);
        $destination->expects(self::once())->method('newFile')->with('Devis-Été-01.pdf', '%PDF-test');
        $root = $this->createMock(IRootFolder::class);
        $root->method('getUserFolder')->with('test-owner')->willReturn($home);
        $service = $this->getMockBuilder(PdfService::class)
            ->setConstructorArgs([$this->createMock(IMailer::class), new FileService($root, 'test-owner'),
                $this->createMock(DataService::class), new FacturXService(), $this->createMock(TemplateService::class)])
            ->onlyMethods(['renderPdf'])->getMock();
        $service->method('renderPdf')->willReturn('%PDF-test');
        $response = $service->generatePDF('<p>Devis</p>', 'Devis/Été&#47;01.pdf', '/Dossiers &amp; devis/2026/');
        self::assertInstanceOf(DataDownloadResponse::class, $response);
        self::assertStringNotContainsString('.pdf.pdf', $response->getHeaders()['Content-Disposition']);
    }

    public function testInvalidArchivePathIsRejectedBeforeWriting(): void {
        $root = $this->createMock(IRootFolder::class);
        $home = $this->createMock(Folder::class);
        $root->method('getUserFolder')->willReturn($home);
        $home->expects(self::never())->method('get');
        $home->expects(self::never())->method('newFile');
        $this->expectException(\InvalidArgumentException::class);
        (new FileService($root, 'test-owner'))->saveContent('%PDF-test', '/Archives/../Documents', 'invoice.pdf');
    }
}
