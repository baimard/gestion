<?php

declare(strict_types=1);

namespace OCA\Gestion\Tests\Unit\Bdd;

use OCA\Gestion\Db\Bdd;
use OCA\Gestion\Service\BackupFormat;
use OCA\Gestion\Service\FileService;
use OCP\IDBConnection;
use OCP\IL10N;
use OCP\Server;
use PHPUnit\Framework\TestCase;

class CompanyLogosTest extends TestCase {
    private IDBConnection $connection;
    private Bdd $db;
    private string $owner;
    private int $company;
    private array $images;
    private bool $storageAvailable = true;

    protected function setUp(): void {
        $this->connection = Server::get(IDBConnection::class);
        $this->connection->beginTransaction();
        $this->owner = 'gestion-logo-' . bin2hex(random_bytes(6));
        $files = $this->createMock(FileService::class);
        $this->images = array_fill_keys(['main', 'header', 'footer'], 'nothing');
        $files->method('getCompanyLogos')->willReturnCallback(function ($company, $owner, $requireStorage): array {
            self::assertTrue($requireStorage);
            if (!$this->storageAvailable) throw new \OCP\Files\StorageNotAvailableException();
            return $this->images;
        });
        $files->method('writeCompanyLogo')->willReturnCallback(function ($company, $position, $png): void {
            self::assertSame($this->company, $company);
            $this->images[$position] = $png === null ? 'nothing' : base64_encode($png);
        });
        $l = $this->createMock(IL10N::class);
        $l->method('t')->willReturnArgument(0);
        $this->db = new Bdd($this->connection, $l, $this->owner, null, $files);
        $this->company = (int)$this->db->createCompany($this->owner);
    }

    protected function tearDown(): void {
        $this->connection->rollBack();
    }

    public function testLockedAndLegacyLogosSurviveRemovalAndPortableRestore(): void {
        ob_start();
        imagepng(imagecreatetruecolor(80, 40));
        $upload = base64_encode(ob_get_clean());
        $original = $this->db->changeCompanyLogo($this->company, 'main', $upload);
        $this->db->changeCompanyLogo($this->company, 'header', $upload);
        $this->db->insertDevis($this->company);
        $quote = (int)json_decode($this->db->getDevis($this->company))[0]->id;
        $first = (int)$this->db->insertFacture($this->company, $quote)['id'];
        $legacy = (int)$this->db->insertFacture($this->company, $quote)['id'];
        $draft = (int)$this->db->insertFacture($this->company, $quote)['id'];
        $this->db->lockDocument('facture', $first, $this->company);
        $this->db->lockDocument('facture', $legacy, $this->company);

        $read = fn ($table, $id) => $this->db->requireRecord($table, $id, $this->company)['logo_snapshot'];
        $digest = $read('facture', $first);
        self::assertNotEmpty($digest);
        self::assertSame($digest, $read('facture', $legacy));
        $this->connection->executeStatement('UPDATE *PREFIX*gestion_facture SET logo_snapshot = NULL WHERE id = ?', [$legacy]);
        $this->connection->executeStatement('UPDATE *PREFIX*gestion_devis SET logo_snapshot = NULL WHERE id = ?', [$quote]);

        $this->db->changeCompanyLogo($this->company, 'main', null);
        $this->db->changeCompanyLogo($this->company, 'main', null);
        self::assertSame('nothing', $this->images['main']);
        self::assertSame($original, $this->images['header']);
        self::assertSame($digest, $read('facture', $legacy));
        self::assertSame($digest, $read('devis', $quote));
        self::assertNull($read('facture', $draft));
        self::assertSame($original, $this->db->getArchivedCompanyLogos($this->company, $digest)['main']);
        $this->db->gestion_duplicate('devis', $quote, $this->company);
        foreach (json_decode($this->db->getDevis($this->company)) as $row) {
            if ((int)$row->id !== $quote) self::assertNull($read('devis', $row->id));
        }

        $tables = BackupFormat::decode(json_encode($this->db->exportBackup($this->owner), JSON_THROW_ON_ERROR));
        self::assertCount(1, $tables['logo_archive']);
        $restored = (int)$this->db->restoreBackup($tables, $this->owner)[0];
        self::assertNotSame($restored, $this->company);
        foreach (json_decode($this->db->getFactures($restored)) as $invoice) {
            $restoredInvoice = json_decode($this->db->getOneFacture($invoice->id, $restored))[0];
            if ($restoredInvoice->locked) self::assertSame($digest, $restoredInvoice->logo_snapshot);
        }
        self::assertSame($original, $this->db->getArchivedCompanyLogos($restored, $digest)['main']);

        $tables['logo_archive'][0]['id_configuration'] = $restored;
        $this->expectException(\InvalidArgumentException::class);
        BackupFormat::decode(json_encode(['format' => 'gestion-backup', 'version' => 1, 'tables' => $tables], JSON_THROW_ON_ERROR));
    }

    public function testStorageFailureLeavesInvoiceEditableAndProfileCanHideAllCompanyLogos(): void {
        $this->db->insertDevis($this->company);
        $quote = (int)json_decode($this->db->getDevis($this->company))[0]->id;
        $invoice = (int)$this->db->insertFacture($this->company, $quote)['id'];
        $this->storageAvailable = false;
        try {
            $this->db->lockDocument('facture', $invoice, $this->company);
            self::fail('A failed logo snapshot must leave the invoice editable.');
        } catch (\OCP\Files\StorageNotAvailableException) {
            $row = $this->db->requireRecord('facture', $invoice, $this->company);
            self::assertSame(0, (int)$row['locked']);
            self::assertNull($row['logo_snapshot']);
        }

        $this->db->saveSenderProfile($this->company, $this->owner, '', ['label' => 'Without logos', 'hide_company_logos' => true]);
        $profile = array_key_first($this->db->getSenderProfiles($this->company));
        $this->db->setDocumentSenderProfile($this->company, 'devis', $quote, $profile);
        $this->db->lockDocument('facture', $invoice, $this->company);
        $row = $this->db->requireRecord('facture', $invoice, $this->company);
        self::assertSame(1, (int)$row['locked']);
        self::assertSame('', $row['logo_snapshot']);
    }

    public function testAnotherOwnerCannotRemoveCompanyLogo(): void {
        $foreign = (int)$this->db->createCompany($this->owner . '-other');
        $this->expectException(\DomainException::class);
        $this->db->changeCompanyLogo($foreign, 'header', null);
    }
}
