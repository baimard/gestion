<?php

declare(strict_types=1);

namespace OCA\Gestion\Tests\Unit\Service;

use OCA\Gestion\Service\GlobalBackup;
use OCA\Gestion\Db\Bdd;
use OCP\IConfig;
use OCP\IDBConnection;
use OCP\IL10N;
use OCP\Server;
use PHPUnit\Framework\TestCase;

final class GlobalBackupTest extends TestCase {
    public function testAllTablesRoundTripAndCorruptArchiveRollsBack(): void {
        $db = Server::get(IDBConnection::class);
        $service = new GlobalBackup($db, Server::get(IConfig::class));
        $db->beginTransaction();
        try {
            $owner = 'backup-test-' . bin2hex(random_bytes(6));
            $store = new Bdd($db, $this->createMock(IL10N::class), $owner);
            $store->createCompany($owner);
            $company = $store->getCompaniesOwner($owner)[0]['id'];
            $otherOwner = $owner . '-other';
            $store->createCompany($otherOwner);
            $store->addShareUser($company, $otherOwner);
            $store->insertDevis($company);
            $quote = json_decode($store->getDevis($company), true)[0]['id'];
            $invoice = $store->insertFacture($company, $quote)['id'];
            $store->lockDocument('facture', $invoice, $company);
            $db->executeStatement('INSERT INTO *PREFIX*gestion_qonto_delivery (company,invoice,account_hash,marker) VALUES (?,?,?,?)',
                [$company, $invoice, str_repeat('0', 64), str_repeat('a', 32)]);
            $scope = str_repeat('b', 64);
            $movement = '00000000-0000-4000-8000-000000000001';
            $db->executeStatement('INSERT INTO *PREFIX*gestion_bank_link (id_configuration,scope_hash,movement,invoice) VALUES (?,?,?,?)', [$company,$scope,$movement,$invoice]);
            $history = $store->history($company);
            $archive = $service->export();
            $bytes = stream_get_contents($archive);
            $this->assertStringNotContainsString($owner, $bytes);
            rewind($archive);
            $counts = $service->read($archive, false);
            $this->assertCount(10, $counts);
            $db->executeStatement('UPDATE *PREFIX*gestion_configuration SET entreprise = ? WHERE id = ?', ['after backup', $company]);
            $db->executeStatement('DELETE FROM *PREFIX*gestion_bank_link WHERE id_configuration=?', [$company]);
            $broken = tmpfile();
            fwrite($broken, substr($bytes, 0, -5));
            rewind($broken);
            try {
                $service->read($broken, true);
                $this->fail('Incomplete archive accepted');
            } catch (\InvalidArgumentException $expected) {
                $this->assertSame('after backup', $store->requireRecord('configuration', $company, $company)['entreprise']);
            }
            rewind($archive);
            $this->assertSame($counts, $service->read($archive, true));
            $this->assertNotSame('after backup', $store->requireRecord('configuration', $company, $company)['entreprise']);
            $this->assertEquals($company, $store->getCompaniesOwner($owner)[0]['id']);
            $this->assertCount(2, $store->getCompaniesList($otherOwner));
            $this->assertEquals($history, $store->history($company));
            $this->assertEquals($invoice, $store->bankLinks($company,$scope,[$movement])[$movement]['id']);
            $this->assertNotEmpty($store->requireRecord('facture', $invoice, $company)['locked']);
            $this->assertSame(str_repeat('a', 32), $db->executeQuery('SELECT marker FROM *PREFIX*gestion_qonto_delivery WHERE company=? AND invoice=?', [$company, $invoice])->fetchOne());
        } finally {
            $db->rollBack();
        }
    }
}
