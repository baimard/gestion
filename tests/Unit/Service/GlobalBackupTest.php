<?php

declare(strict_types=1);

namespace OCA\Gestion\Tests\Unit\Service;

use OCA\Gestion\Service\GlobalBackup;
use OCA\Gestion\Db\Bdd;
use OCA\Gestion\Service\FileService;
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
            $store = new Bdd($db, $this->createMock(IL10N::class), $owner, null, $this->createStub(FileService::class));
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
            $images = json_encode(['main' => 'nothing', 'header' => 'nothing', 'footer' => 'nothing'], JSON_THROW_ON_ERROR);
            $digest = hash('sha256', $images);
            $db->executeStatement('INSERT INTO *PREFIX*gestion_logo_archive (id_configuration,digest,images) VALUES (?,?,?)', [$company, $digest, $images]);
            $history = $store->history($company);
            $archive = $service->export();
            $bytes = stream_get_contents($archive);
            $this->assertStringNotContainsString($owner, $bytes);
            rewind($archive);
            $counts = $service->read($archive, false);
            $this->assertCount(11, $counts);
            $this->assertArrayHasKey('logo_archive', $counts);
            $db->executeStatement('UPDATE *PREFIX*gestion_configuration SET entreprise = ? WHERE id = ?', ['after backup', $company]);
            $db->executeStatement('DELETE FROM *PREFIX*gestion_bank_link WHERE id_configuration=?', [$company]);
            $db->executeStatement('DELETE FROM *PREFIX*gestion_logo_archive WHERE id_configuration = ?', [$company]);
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
            $this->assertSame($images, $db->executeQuery('SELECT images FROM *PREFIX*gestion_logo_archive WHERE id_configuration = ? AND digest = ?', [$company, $digest])->fetchOne());
            $this->assertEquals($invoice, $store->bankLinks($company,$scope,[$movement])[$movement]['id']);
            $this->assertNotEmpty($store->requireRecord('facture', $invoice, $company)['locked']);
            $this->assertSame(str_repeat('a', 32), $db->executeQuery('SELECT marker FROM *PREFIX*gestion_qonto_delivery WHERE company=? AND invoice=?', [$company, $invoice])->fetchOne());
        } finally {
            $db->rollBack();
        }
    }

    public function legacyLayouts(): array {
        return ['4.0.1' => [true], 'before bank links' => [false]];
    }

    /** @dataProvider legacyLayouts */
    public function testOlderArchiveRestoresLockedInvoice(bool $hasBankLinks): void {
        $db = Server::get(IDBConnection::class);
        $prefix = Server::get(IConfig::class)->getSystemValueString('dbtableprefix', 'oc_');
        $config = $this->createMock(IConfig::class);
        $config->method('getSystemValueString')->willReturnCallback(static fn ($name) => $name === 'secret' ? 'test-backup-secret' : $prefix);
        $service = new GlobalBackup($db, $config);
        $db->beginTransaction();
        try {
            $owner = 'legacy-backup-' . bin2hex(random_bytes(6));
            $store = new Bdd($db, $this->createMock(IL10N::class), $owner, null, $this->createStub(FileService::class));
            $company = $store->createCompany($owner);
            $store->insertDevis($company);
            $quote = json_decode($store->getDevis($company), true)[0]['id'];
            $invoice = $store->insertFacture($company, $quote)['id'];
            $store->lockDocument('facture', $invoice, $company);
            $schema = $db->createSchema();
            $tables = ['configuration', 'client', 'produit', 'devis', 'facture', 'produit_devis', 'conf_share', 'history', 'qonto_delivery'];
            if ($hasBankLinks) $tables[] = 'bank_link';
            $layout = [];
            $frames = [];
            foreach ($tables as $table) {
                $columns = array_keys($schema->getTable($prefix . 'gestion_' . $table)->getColumns());
                if ($table === 'qonto_delivery') $columns = array_diff($columns, ['payment_link_id', 'payment_link_pending']);
                if (in_array($table, ['devis', 'facture'], true)) {
                    $columns = array_diff($columns, ['sender_snapshot', 'template_snapshot', 'logo_snapshot']);
                    if ($table === 'facture') $columns = array_diff($columns, ['sender_profile']);
                }
                sort($columns);
                $layout[$table] = $columns;
                $id = ['configuration' => $company, 'devis' => $quote, 'facture' => $invoice][$table] ?? null;
                if ($id !== null) {
                    $row = $store->requireRecord($table, $id, $company);
                    $frames[] = [$table, [array_intersect_key($row, array_flip($columns))]];
                }
            }

            // Encode the previous on-disk format independently of the current exporter.
            $key = hash_hkdf('sha256', 'test-backup-secret', 32, 'Gestion global backup v1');
            [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
            $file = tmpfile();
            fwrite($file, "GESTION-BACKUP-1\n" . $header);
            foreach ([$layout, ...$frames, []] as $frame) {
                $tag = $frame === [] ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_PUSH;
                $bytes = sodium_crypto_secretstream_xchacha20poly1305_push($state, json_encode($frame, JSON_THROW_ON_ERROR), '', $tag);
                fwrite($file, pack('N', strlen($bytes)) . $bytes);
            }
            rewind($file);
            $counts = $service->read($file, false);
            self::assertSame(1, $counts['facture']);
            rewind($file);
            self::assertSame($counts, $service->read($file, true));
            $restored = $store->requireRecord('facture', $invoice, $company);
            self::assertNotEmpty($restored['locked']);
            self::assertNotEmpty($restored['issuer_snapshot']);
            self::assertNull($restored['sender_profile']);
            self::assertNull($restored['sender_snapshot']);
            self::assertNull($restored['template_snapshot']);
            self::assertNull($restored['logo_snapshot']);
        } finally {
            $db->rollBack();
        }
    }
}
