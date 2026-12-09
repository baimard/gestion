<?php

declare(strict_types=1);

namespace OCA\Gestion\Tests\Unit\Bdd;

use OCA\Gestion\Db\Bdd;
use OCA\Gestion\Service\FileService;
use OCA\Gestion\Service\BackupFormat;
use OCP\IDBConnection;
use OCP\IL10N;
use OCP\Server;
use PHPUnit\Framework\TestCase;

class SenderProfilesTest extends TestCase {
    private IDBConnection $connection;
    private Bdd $db;
    private string $owner;
    private int $company;

    protected function setUp(): void {
        $this->connection = Server::get(IDBConnection::class);
        $this->connection->beginTransaction();
        $l = $this->createMock(IL10N::class);
        $l->method('t')->willReturnCallback(static fn ($text) => $text);
        $this->owner = 'sender-profile-test-' . bin2hex(random_bytes(6));
        $this->db = new Bdd($this->connection, $l, $this->owner, null, $this->createStub(FileService::class));
        $this->db->createCompany($this->owner);
        $this->company = (int)$this->db->getCompaniesOwner($this->owner)[0]['id'];
    }

    protected function tearDown(): void {
        $this->connection->rollBack();
    }

    public function testProfileFollowsInvoiceAndRestoredQuoteAndIsProtectedAfterFinalization(): void {
        $this->db->saveSenderProfile($this->company, $this->owner, '', [
            'label' => 'Expert',
            'contact' => 'Jane Doe',
            'hide_company_logos' => true,
        ]);
        $profile = array_key_first($this->db->getSenderProfiles($this->company));
        $this->db->insertDevis($this->company);
        $quote = (int)json_decode($this->db->getDevis($this->company))[0]->id;
        $this->db->setDocumentSenderProfile($this->company, 'devis', $quote, $profile);
        $invoice = $this->db->insertFacture($this->company, $quote)['id'];
        $this->assertSame($profile, json_decode($this->db->getOneFacture($invoice, $this->company))[0]->sender_profile);

        $this->db->gestion_duplicate('devis', $quote, $this->company);
        foreach (json_decode($this->db->getDevis($this->company)) as $entry) {
            $this->assertSame($profile, json_decode($this->db->getOneDevis($entry->id, $this->company))[0]->sender_profile);
        }

        $tables = BackupFormat::decode(json_encode($this->db->exportBackup($this->owner), JSON_THROW_ON_ERROR));
        $restored = (int)$this->db->restoreBackup($tables, $this->owner)[0];
        $restoredQuote = json_decode($this->db->getDevis($restored))[0]->id;
        $this->assertSame($profile, json_decode($this->db->getOneDevis($restoredQuote, $restored))[0]->sender_profile);
        $this->assertSame('Jane Doe', $this->db->getSenderProfiles($restored)[$profile]['contact']);
        $this->assertTrue($this->db->getSenderProfiles($restored)[$profile]['hide_company_logos']);

        $this->db->lockDocument('facture', $invoice, $this->company);
        foreach ([
            fn () => $this->db->setDocumentSenderProfile($this->company, 'devis', $quote, ''),
            fn () => $this->db->setDocumentSenderProfile($this->company, 'facture', $invoice, ''),
            fn () => $this->db->saveSenderProfile($this->company, $this->owner, $profile, null),
        ] as $operation) {
            try {
                $operation();
                $this->fail('A finalized document must protect its quote and profile.');
            } catch (\DomainException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
    }

    public function testDraftUsesLatestProfileIndependentlyOfLockedInvoiceOnTheSameQuote(): void {
        $this->db->saveSenderProfile($this->company, $this->owner, '', ['label' => 'Warehouse', 'contact' => 'Alice']);
        $profile = array_key_first($this->db->getSenderProfiles($this->company));
        $this->db->insertDevis($this->company);
        $quote = (int)json_decode($this->db->getDevis($this->company))[0]->id;
        $first = $this->db->insertFacture($this->company, $quote)['id'];
        $second = $this->db->insertFacture($this->company, $quote)['id'];
        $this->db->setDocumentSenderProfile($this->company, 'devis', $quote, $profile);
        $this->db->lockDocument('facture', $first, $this->company);
        self::assertSame('Alice', json_decode($this->db->requireRecord('facture', $first, $this->company)['sender_snapshot'], true)['contact']);
        // Older versions only stored the reference. Capture that state on the first profile change.
        $this->connection->executeStatement('UPDATE *PREFIX*gestion_facture SET sender_snapshot = NULL WHERE id = ?', [$first]);
        $this->db->saveSenderProfile($this->company, $this->owner, $profile, ['label' => 'Warehouse', 'contact' => 'Bob']);

        $invoice = fn (int $id) => json_decode($this->db->getOneFacture($id, $this->company))[0];
        self::assertSame('Alice', json_decode($invoice($first)->sender_snapshot, true)['contact']);
        self::assertSame('Alice', json_decode(json_decode($this->db->getOneDevis($quote, $this->company))[0]->sender_snapshot, true)['contact']);
        self::assertNull($invoice($second)->sender_snapshot);
        self::assertSame('Bob', $this->db->getSenderProfiles($this->company)[$invoice($second)->sender_profile]['contact']);

        $this->db->setDocumentSenderProfile($this->company, 'facture', $second, '');
        self::assertSame('', $invoice($second)->sender_profile);
        $this->db->setDocumentSenderProfile($this->company, 'facture', $second, null);
        self::assertSame($profile, $invoice($second)->sender_profile);
        self::assertNull($invoice($second)->invoice_sender_profile);
        $this->db->setDocumentSenderProfile($this->company, 'facture', $second, $profile);
        $this->db->lockDocument('facture', $second, $this->company);
        $this->db->saveSenderProfile($this->company, $this->owner, $profile, ['label' => 'Warehouse', 'contact' => 'Charlie']);
        self::assertSame('Alice', json_decode($invoice($first)->sender_snapshot, true)['contact']);
        self::assertSame('Bob', json_decode($invoice($second)->sender_snapshot, true)['contact']);

        $restored = (int)$this->db->restoreBackup(BackupFormat::decode(json_encode($this->db->exportBackup($this->owner), JSON_THROW_ON_ERROR)), $this->owner)[0];
        $contacts = [];
        foreach (json_decode($this->db->getFactures($restored)) as $restoredInvoice) {
            $saved = json_decode($this->db->getOneFacture($restoredInvoice->id, $restored))[0];
            $contacts[] = json_decode($saved->sender_snapshot, true)['contact'];
        }
        self::assertEqualsCanonicalizing(['Alice', 'Bob'], $contacts);
    }

    public function testFinalizationKeepsInvoiceOverrideAndQuoteProfileSeparate(): void {
        $this->db->saveSenderProfile($this->company, $this->owner, '', ['label' => 'Office']);
        $this->db->saveSenderProfile($this->company, $this->owner, '', ['label' => 'Workshop']);
        $profiles = array_flip(array_map(static fn ($entry) => $entry['label'], $this->db->getSenderProfiles($this->company)));
        $this->db->insertDevis($this->company);
        $quote = (int)json_decode($this->db->getDevis($this->company))[0]->id;
        $this->db->setDocumentSenderProfile($this->company, 'devis', $quote, $profiles['Office']);
        $invoice = $this->db->insertFacture($this->company, $quote)['id'];
        $this->db->setDocumentSenderProfile($this->company, 'facture', $invoice, $profiles['Workshop']);
        $this->db->lockDocument('facture', $invoice, $this->company);
        self::assertSame('Workshop', json_decode($this->db->requireRecord('facture', $invoice, $this->company)['sender_snapshot'], true)['label']);
        self::assertSame('Office', json_decode($this->db->requireRecord('devis', $quote, $this->company)['sender_snapshot'], true)['label']);

        $another = $this->db->insertFacture($this->company, $quote)['id'];
        $this->db->setDocumentSenderProfile($this->company, 'facture', $another, '');
        $this->db->lockDocument('facture', $another, $this->company);
        $record = $this->db->requireRecord('facture', $another, $this->company);
        self::assertSame('', $record['sender_profile']);
        self::assertNull($record['sender_snapshot']);
    }

    public function testPortableBackupRejectsAnInvalidStoredSenderLogo(): void {
        $this->db->insertDevis($this->company);
        $quote = (int)json_decode($this->db->getDevis($this->company))[0]->id;
        $this->db->insertFacture($this->company, $quote);
        $backup = $this->db->exportBackup($this->owner);
        $backup['tables']['facture'][0]['sender_snapshot'] = json_encode(['label' => 'Archived', 'logo' => 'invalid'], JSON_THROW_ON_ERROR);
        $this->expectException(\InvalidArgumentException::class);
        BackupFormat::decode(json_encode($backup, JSON_THROW_ON_ERROR));
    }

    public function testCannotAssignProfileFromAnotherCompany(): void {
        $this->db->saveSenderProfile($this->company, $this->owner, '', ['label' => 'Private']);
        $profile = array_key_first($this->db->getSenderProfiles($this->company));
        $this->db->createCompany($this->owner);
        $otherCompany = (int)$this->db->getCompaniesOwner($this->owner)[1]['id'];
        $this->db->insertDevis($otherCompany);
        $quote = (int)json_decode($this->db->getDevis($otherCompany))[0]->id;
        $invoice = $this->db->insertFacture($otherCompany, $quote)['id'];
        foreach ([['devis', $quote], ['facture', $invoice]] as [$table, $document]) {
            foreach ([[$otherCompany, $profile], [$this->company, '']] as [$company, $choice]) {
                try {
                    $this->db->setDocumentSenderProfile($company, $table, $document, $choice);
                    self::fail('Foreign profiles and documents must be rejected.');
                } catch (\InvalidArgumentException $e) {
                    self::assertNotSame('', $e->getMessage());
                }
            }
        }
    }
}
