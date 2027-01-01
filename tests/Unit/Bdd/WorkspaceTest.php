<?php
namespace OCA\Gestion\Tests\Unit\Bdd;

use OCA\Gestion\Db\Bdd;
use OCA\Gestion\Service\FileService;
use OCA\Gestion\Service\BackupFormat;
use OCA\Gestion\Service\MonthlyTaxes;
use PHPUnit\Framework\TestCase;
use OCP\IL10N;

class WorkspaceTest extends TestCase {
    private $connection;
    private Bdd $db;
    private int $company;
    private string $owner;

    protected function setUp(): void {
        $this->connection = \OCP\Server::get(\OCP\IDBConnection::class);
        $this->connection->beginTransaction();
        $l = $this->createMock(IL10N::class);
        $l->method('t')->willReturnCallback(fn ($text) => $text);
        $this->owner = 'workspace-test-' . bin2hex(random_bytes(6));
        $this->db = new Bdd($this->connection, $l, $this->owner, null, $this->createStub(FileService::class));
        $this->db->createCompany($this->owner);
        $this->company = (int)$this->db->getCompaniesOwner($this->owner)[0]['id'];
    }
    protected function tearDown(): void { $this->connection->rollBack(); }

    public function testBankMatchCandidatesExcludeOtherCompaniesDraftsAndExistingLinks(): void {
        $other = (int)$this->db->createCompany($this->owner . '-other', 'france');
        $this->db->setBillingMode($this->company, $this->owner, 'france', 'both');
        $invoices = [];
        foreach ([$this->company, $other] as $company) {
            $this->db->insertDevis($company);
            $quote = (int)json_decode($this->db->getDevis($company), true)[0]['id'];
            $invoices[$company] = (int)$this->db->insertFacture($company, $quote)['id'];
            $this->db->lockDocument('facture', $invoices[$company], $company);
            $this->db->insertFacture($company, $quote);
        }
        $today = (new \DateTimeImmutable())->format('Y-m-d');
        self::assertSame([$invoices[$this->company]], array_map('intval', array_column(
            $this->db->bankMatchCandidates($this->company, $today, $today), 'id'
        )));
        $this->connection->executeStatement(
            'INSERT INTO *PREFIX*gestion_bank_link (id_configuration, scope_hash, movement, invoice) VALUES (?, ?, ?, ?)',
            [$this->company, str_repeat('a', 64), '00000000-0000-4000-8000-000000000001', $invoices[$this->company]]
        );
        self::assertSame([], $this->db->bankMatchCandidates($this->company, $today, $today));
    }

    public function testNavigationCountsAreScopedToOneCompany(): void {
        $other = (int)$this->db->createCompany($this->owner . '-other');
        $this->db->insertClient($other);
        $this->db->insertProduit($other);
        $this->db->insertDevis($other);
        $quote = (int)json_decode($this->db->getDevis($other))[0]->id;
        $this->db->insertFacture($other, $quote);
        $this->db->insertClient($this->company);
        $this->db->insertClient($this->company);
        self::assertEquals(['client' => 2, 'devis' => 0, 'facture' => 0, 'produit' => 0], $this->db->getCompanyCounts($this->company));
        self::assertEquals(['client' => 1, 'devis' => 1, 'facture' => 1, 'produit' => 1], $this->db->getCompanyCounts($other));
    }

    public function testMonthlyTurnoverUsesOnlyLinesAndProductsFromTheInvoiceCompany(): void {
        $fixture = $this->fixture();
        $this->db->gestion_update('produit', 'prix_unitaire', '12.34', $fixture['product'], $this->company);
        $this->db->insertFacture($this->company, $fixture['quote'], '2026-03-15');
        $monthly = fn () => json_decode($this->db->getAnnualTurnoverPerMonthNoVat($this->company), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([['y' => '2026', 'm' => '3', 'total' => 12.34]], $monthly());

        $other = (int)$this->db->createCompany($this->owner . '-other');
        $this->connection->executeStatement('UPDATE *PREFIX*gestion_produit_devis SET id_configuration = ? WHERE id = ?', [$other, $fixture['line']]);
        self::assertSame([], $monthly());
        $this->connection->executeStatement('UPDATE *PREFIX*gestion_produit_devis SET id_configuration = ? WHERE id = ?', [$this->company, $fixture['line']]);
        $this->connection->executeStatement('UPDATE *PREFIX*gestion_produit SET id_configuration = ? WHERE id = ?', [$other, $fixture['product']]);
        self::assertSame([], $monthly());
    }

    public function testElectronicComparisonUsesIssueMonthFrozenCurrencyAndFacturXTotals(): void {
        $this->db->setBillingMode($this->company, $this->owner, 'france', 'both');
        $fixture = $this->fixture();
        $this->db->gestion_update('client', 'entreprise', 'Été & Cie', $fixture['client'], $this->company);
        $this->db->gestion_update('produit', 'prix_unitaire', '0.06', $fixture['product'], $this->company);
        $this->db->gestion_update('produit', 'vat', '20', $fixture['product'], $this->company);
        $this->db->insertProduitDevis($fixture['quote'], $this->company);
        foreach (json_decode($this->db->getListProduit($fixture['quote'], $this->company)) as $line) {
            $this->db->gestion_update('produit_devis', 'discount', '50', $line->pdid, $this->company);
        }
        $ids = [];
        foreach (['2024-02-29', null, '2024-03-01', '2024-02-10'] as $index => $issued) {
            $id = $ids[] = $this->db->insertFacture($this->company, $fixture['quote'], '2024-04-15')['id'];
            $this->connection->executeStatement(
                'UPDATE *PREFIX*gestion_facture SET num = ?, issued_on = ?, date = ? WHERE id = ?',
                ['A&amp;B-' . $index, $issued, '2024-02-01', $id]
            );
            if ($index !== 3) $this->db->lockDocument('facture', $id, $this->company);
        }
        $this->db->gestion_updateConfiguration('devise', 'CAD', $this->company);
        $other = (int)$this->db->createCompany($this->owner . '-other', 'france');
        $remote = '00000000-0000-4000-8000-000000000001';
        foreach ([$this->company, $other] as $index => $company) {
            $this->connection->executeStatement(
                'INSERT INTO *PREFIX*gestion_qonto_delivery (company,invoice,account_hash,marker,remote_id) VALUES (?,?,?,?,?)',
                [$company, $ids[$index], hash('sha256', 'fixture-org'), str_repeat('a', 32), $remote]
            );
        }
        $read = fn (string $login) => $this->db->finalizedFranceInvoicesForComparison($this->company, $login, '2024-02');
        $rows = $read('fixture-org');
        // Two discounted lines of 3 cents at 20% VAT have 1 cent of VAT together.
        self::assertSame([
            'id' => $ids[0], 'number' => 'A&B-0', 'date' => '2024-02-29', 'customer' => 'Été & Cie',
            'amountCents' => 7, 'currency' => 'EUR', 'remoteId' => $remote,
        ], $rows[0]);
        self::assertSame([$ids[0], $ids[1]], array_column($rows, 'id'));
        self::assertSame('2024-02-01', $rows[1]['date']);
        self::assertNull($rows[1]['remoteId']);
        self::assertSame([null, null], array_column($read('another-org'), 'remoteId'));
        self::assertSame([], $this->db->finalizedFranceInvoicesForComparison($other, 'fixture-org', '2024-02'));
        $this->connection->executeStatement('UPDATE *PREFIX*gestion_devis SET billing_mode = ? WHERE id = ?', ['global', $fixture['quote']]);
        self::assertSame([], $read('fixture-org'));
    }

    public function testMonthlyTaxesUseFinalizedInvoicesAndOriginalMonthProfileAndCurrency(): void {
        $this->db->setBillingMode($this->company, $this->owner, 'france', 'both');
        $f = $this->fixture();
        $this->db->gestion_update('produit', 'prix_unitaire', '100', $f['product'], $this->company);
        $this->db->gestion_update('produit', 'vat', '20', $f['product'], $this->company);
        $this->db->gestion_update('produit_devis', 'discount', '10', $f['line'], $this->company);
        $read = fn () => MonthlyTaxes::summarize($this->db->finalizedInvoicesForTaxes($this->company));
        $this->db->insertFacture($this->company, $f['quote'], '2026-03-15');
        self::assertSame([], $read());

        foreach (['2026-01-31', '2026-01-31', null] as $issued) {
            $id = $this->db->insertFacture($this->company, $f['quote'], '2026-03-15')['id'];
            $this->connection->executeStatement(
                'UPDATE *PREFIX*gestion_facture SET issued_on = ?, date = ? WHERE id = ?', [$issued, '2025-12-01', $id]
            );
            $this->db->lockDocument('facture', $id, $this->company);
        }
        $this->db->setBillingMode($this->company, $this->owner, 'canada', 'both');
        $this->db->gestion_updateConfiguration('devise', 'CAD', $this->company);
        $groups = $read();
        self::assertSame(['2026-01', '2025-12'], array_column($groups, 'month'));
        self::assertSame([3600, 1800], array_column($groups, 'totalCents'));
        self::assertSame('france', $groups[0]['mode']);
        self::assertSame('EUR', $groups[0]['currency']);
        self::assertSame([['kind' => 'VAT', 'name' => null, 'rate' => 20.0, 'baseCents' => 18000, 'cents' => 3600]], $groups[0]['taxes']);

        $other = (int)$this->db->createCompany($this->owner . '-other');
        self::assertSame([], MonthlyTaxes::summarize($this->db->finalizedInvoicesForTaxes($other)));
        $this->connection->executeStatement('UPDATE *PREFIX*gestion_produit_devis SET id_configuration = ? WHERE id = ?', [$other, $f['line']]);
        self::assertSame([], $read());
    }

    /** @dataProvider customTaxModes */
    public function testMonthlyTaxesRespectFrozenLineTaxesAndMode(string $mode): void {
        $this->db->setBillingMode($this->company, $this->owner, $mode, 'both');
        $f = $this->fixture();
        $this->db->gestion_update('produit', 'prix_unitaire', '100', $f['product'], $this->company);
        $this->db->gestion_update('produit', 'vat', '20', $f['product'], $this->company);
        $tax = $this->db->saveCompanyTax($this->company, $this->owner, '', 'Local & city', '7.125');
        $this->db->selectCompanyTaxes($this->company, 'produit', $f['product'], [$tax]);
        $this->db->selectCompanyTaxes($this->company, 'devis', $f['quote'], [$tax]);
        $invoice = $this->db->insertFacture($this->company, $f['quote']);
        $this->db->lockDocument('facture', $invoice['id'], $this->company);
        $this->db->saveCompanyTax($this->company, $this->owner, $tax, 'Renamed', '20');
        $this->db->setBillingMode($this->company, $this->owner, 'france', 'both');
        $group = MonthlyTaxes::summarize($this->db->finalizedInvoicesForTaxes($this->company))[0];
        self::assertSame($mode, $group['mode']);
        self::assertSame($mode === 'canada' ? 2211 : 2713, $group['totalCents']);
        $taxes = array_column($group['taxes'], null, 'kind');
        self::assertSame(['kind' => 'custom', 'name' => 'Local & city', 'rate' => 7.125, 'baseCents' => 10000, 'cents' => 713], $taxes['custom']);
        if ($mode === 'canada') {
            self::assertArrayNotHasKey('VAT', $taxes);
            self::assertSame(500, $taxes['GST']['cents']);
            self::assertSame(998, $taxes['QST']['cents']);
            self::assertSame(9.975, $taxes['QST']['rate']);
        } else {
            self::assertSame(2000, $taxes['manual']['cents']);
        }
    }

    public function testCompanyNoticeStoresUnicodeAndRoundTripsReservedCharacters(): void {
        $value = "Délai et pénalité de 5 %\n\n<em>Été & Noël</em>";
        $this->db->gestion_updateConfiguration('mentions_default', $value, $this->company);
        $stored = $this->db->requireRecord('configuration', $this->company, $this->company)['mentions_default'];
        $this->assertStringContainsString('Délai', $stored);
        $this->assertStringContainsString('&lt;em&gt;', $stored);
        $this->assertSame($value, \OCA\Gestion\Service\StoredText::multiline($stored));
    }

    public function testLegalFieldsRemainFreeTextWhenChoosingABillingProfile(): void {
        $this->db->insertClient($this->company);
        $client = (int)json_decode($this->db->getClients($this->company), true)[0]['id'];
        $this->connection->executeStatement(
            'UPDATE *PREFIX*gestion_configuration SET billing_mode = ? WHERE id = ?', ['legacy', $this->company]
        );
        foreach (['legacy', 'france', 'canada', 'global'] as $mode) {
            if ($mode !== 'legacy') {
                $this->db->setBillingMode($this->company, $this->owner, $mode, 'both');
                $this->assertSame($storedCompany, array_intersect_key($this->db->requireRecord('configuration', $this->company, $this->company), $storedCompany));
                $this->assertSame($storedClient, array_intersect_key($this->db->requireRecord('client', $client, $this->company), $storedClient));
            }
            $companyValues = ['legal_one' => "Coopérative & associés ($mode)", 'legal_two' => 'Dossier 007-B', 'vat_number' => ''];
            $clientValues = ['legal_one' => '', 'company_identification' => "Registre 00-A ($mode)", 'vat_number' => 'En cours'];
            foreach ($companyValues as $field => $value) {
                $this->db->gestion_updateConfiguration($field, $value, $this->company);
            }
            foreach ($clientValues as $field => $value) {
                $this->db->gestion_update('client', $field, $value, $client, $this->company);
            }
            $storedCompany = array_intersect_key($this->db->requireRecord('configuration', $this->company, $this->company), $companyValues);
            $storedClient = array_intersect_key($this->db->requireRecord('client', $client, $this->company), $clientValues);
            foreach ($companyValues as $field => $value) {
                $this->assertSame($value, \OCA\Gestion\Service\StoredText::decode($storedCompany[$field]));
            }
            foreach ($clientValues as $field => $value) {
                $this->assertSame($value, \OCA\Gestion\Service\StoredText::decode($storedClient[$field]));
            }
        }
    }

    public function testSharedEditorCannotChangeIbanAndLegacyJoinStaysInCompany(): void {
        $other = $this->owner . '-shared';
        $this->db->addShareUser($this->company, $other);
        $this->db->gestion_updateConfiguration('iban', 'free text', $this->company);
        $editor = new Bdd($this->connection, $this->createMock(IL10N::class), $other, null, $this->createStub(FileService::class));
        try {
            $editor->gestion_updateConfiguration('iban', 'changed', $this->company);
            self::fail('Shared editor changed payment details');
        } catch (\DomainException $e) { self::assertSame(403, $e->getCode()); }
        self::assertSame('free text', $this->db->requireRecord('configuration', $this->company, $this->company)['iban']);
        $second = (int)$this->db->createCompany($other);
        $this->db->insertClient($second, ['entreprise' => 'Second company client']);
        $foreign = json_decode($this->db->getClients($second))[0];
        $fixture = $this->fixture();
        $this->connection->executeStatement('UPDATE *PREFIX*gestion_devis SET id_client = ? WHERE id = ?', [$foreign->id, $fixture['quote']]);
        self::assertSame([], json_decode($this->db->getClientbyiddevis($fixture['quote'], $this->company)));
        self::assertNull(json_decode($this->db->getOneDevis($fixture['quote'], $this->company))[0]->entreprise);
    }

    /** @dataProvider restoredDeliveryStates */
    public function testPersonalRestoreQuarantinesHistoricalInvoices(bool $tracked): void {
        $this->db->setBillingMode($this->company, $this->owner, 'france', 'both');
        $fixture = $this->fixture();
        $invoice = $this->db->insertFacture($this->company, $fixture['quote'])['id'];
        $this->db->lockDocument('facture', $invoice, $this->company);
        $marker = str_repeat('b', 32);
        if ($tracked) {
            $this->connection->executeStatement('INSERT INTO *PREFIX*gestion_qonto_delivery (company,invoice,account_hash,marker) VALUES (?,?,?,?)',
                [$this->company, $invoice, str_repeat('a',64), $marker]);
        }
        $tables = BackupFormat::decode(json_encode($this->db->exportBackup($this->owner)));
        $restored = $this->db->restoreBackup($tables, $this->owner)[0];
        $state = $this->connection->executeQuery('SELECT * FROM *PREFIX*gestion_qonto_delivery WHERE company = ?', [$restored])->fetch();
        self::assertSame($tracked ? 2 : 3, (int)$state['accepted']);
        self::assertSame($tracked ? $marker : '', $state['marker']);
        self::assertNull($state['remote_id']);
    }
    public static function restoredDeliveryStates(): array { return [[true], [false]]; }

    public function testBankInvoiceAssociationIsLocalScopedAndReversible(): void {
        $fixture = $this->fixture();
        $invoice = (int)$this->db->insertFacture($this->company,$fixture['quote'])['id'];
        $before = $this->db->requireRecord('facture', $invoice, $this->company);
        $this->connection->executeStatement('UPDATE *PREFIX*gestion_configuration SET billing_mode=?, einvoice_provider=?, einvoice_provider_config=? WHERE id=?',
            ['france','qonto',json_encode(['login'=>'fixture','bank_read'=>true]),$this->company]);
        $account = '00000000-0000-4000-8000-000000000001';
        $movement = '00000000-0000-4000-8000-000000000002';
        $scope = \OCA\Gestion\Service\QontoApi::accountScope('fixture', $account);
        $change = fn($target,$expected) => $this->db->changeBankLink($this->company,'fixture',$account,$movement,$target,$expected);
        $change($invoice,0);
        $change($invoice,0);
        self::assertEquals($invoice,$this->db->bankLinks($this->company,$scope,[$movement])[$movement]['id']);
        self::assertSame([], $this->db->bankLinks($this->company,'different account',[$movement]));
        self::assertSame([], $this->db->bankLinks($this->company+1,$scope,[$movement]));
        self::assertSame($invoice, $this->db->bankInvoiceChoices($this->company,'Ada',1)['items'][0]['id']);
        try { $change(0,0); self::fail('Expected stale link conflict'); }
        catch (\DomainException $e) { self::assertSame(409,$e->getCode()); }
        $this->db->createCompany($this->owner,'france');
        $other = (int)$this->connection->executeQuery('SELECT MAX(id) FROM *PREFIX*gestion_configuration WHERE id_nextcloud=?',[$this->owner])->fetchOne();
        $this->db->insertDevis($other);
        $quote = (int)json_decode($this->db->getDevis($other),true)[0]['id'];
        $foreign = (int)$this->db->insertFacture($other,$quote)['id'];
        try { $change($foreign,$invoice); self::fail('Expected company isolation'); }
        catch (\InvalidArgumentException $e) { self::assertSame('Record not found in this company.', $e->getMessage()); }
        $change(0,$invoice);
        self::assertSame([], $this->db->bankLinks($this->company,$scope,[$movement]));
        self::assertSame($before, $this->db->requireRecord('facture',$invoice,$this->company));
    }

    private function fixture(): array {
        $this->db->insertClient($this->company, ['nom' => 'Test;new\nline', 'prenom' => 'Ada', 'mail' => 'ada@example.test']);
        $client = json_decode($this->db->getClients($this->company), true)[0]['id'];
        $this->db->insertProduit($this->company);
        $product = json_decode($this->db->getProduits($this->company), true)[0]['id'];
        $this->db->insertDevis($this->company);
        $quote = json_decode($this->db->getDevis($this->company), true)[0]['id'];
        $this->db->gestion_update('devis', 'id_client', $client, $quote, $this->company);
        $this->db->insertProduitDevis($quote, $this->company);
        $line = json_decode($this->db->getListProduit($quote, $this->company), true)[0]['pdid'];
        return compact('client', 'product', 'quote', 'line');
    }

    public function testOwnerCanSwitchBetweenAllCompanyModes(): void {
        $this->assertSame('global', $this->db->requireRecord('configuration', $this->company, $this->company)['billing_mode']);
        foreach (['france', 'canada', 'global'] as $mode) {
            $this->db->setBillingMode($this->company, $this->owner, $mode, 'both');
            $this->assertSame($mode, $this->db->requireRecord('configuration', $this->company, $this->company)['billing_mode']);
        }
    }

    /** @dataProvider historicalCompanyModes */
    public function testRestoredCompanyDefaultsDoNotChangeHistoricalQuotes(?string $oldMode, string $companyMode): void {
        $this->fixture();
        $backup = $this->db->exportBackup($this->owner);
        foreach (['configuration', 'devis'] as $table) {
            if ($oldMode === null) {
                unset($backup['tables'][$table][0]['billing_mode']);
            } else {
                $backup['tables'][$table][0]['billing_mode'] = $oldMode;
            }
        }
        $restored = $this->db->restoreBackup(BackupFormat::decode(json_encode($backup)), $this->owner)[0];
        $this->assertSame($companyMode, $this->db->requireRecord('configuration', $restored, $restored)['billing_mode']);
        $this->assertSame($oldMode ?? 'legacy', json_decode($this->db->getDevis($restored), true)[0]['billing_mode']);
    }

    public function historicalCompanyModes(): array {
        return [[null, 'france'], ['legacy', 'france'], ['global', 'global'], ['canada', 'canada']];
    }

    /** @dataProvider customTaxModes */
    public function testCustomTaxUnionAndFrozenInvoice(string $mode): void {
        $this->db->setBillingMode($this->company, $this->owner, $mode, 'both');
        $f = $this->fixture();
        $local = $this->db->saveCompanyTax($this->company, $this->owner, '', 'Local & city', '7.125');
        $other = $this->db->saveCompanyTax($this->company, $this->owner, '', 'Levy', '2');
        $this->db->gestion_update('produit', 'prix_unitaire', '100', $f['product'], $this->company);
        $this->db->gestion_update('produit_devis', 'discount', '10', $f['line'], $this->company);
        $this->db->selectCompanyTaxes($this->company, 'produit', $f['product'], [$local]);
        $this->db->selectCompanyTaxes($this->company, 'devis', $f['quote'], [$other, $local]);
        $read = fn () => json_decode($this->db->getListProduit($f['quote'], $this->company), true)[0]['custom_taxes'];
        $this->assertSame([641, 180], array_column($read(), 'cents'));
        $this->db->saveCompanyTax($this->company, $this->owner, $local, 'Revised <local>', '7.5');
        $expected = $read();
        $this->assertSame([675, 180], array_column($expected, 'cents'));
        $invoice = $this->db->insertFacture($this->company, $f['quote']);
        $this->db->lockDocument('facture', $invoice['id'], $this->company);
        $this->db->saveCompanyTax($this->company, $this->owner, $local, 'New name', '0');
        $this->assertSame($expected, $read());
        $restored = $this->db->restoreBackup(BackupFormat::decode(json_encode($this->db->exportBackup($this->owner))), $this->owner)[0];
        $quote = json_decode($this->db->getDevis($restored), true)[0]['id'];
        $this->assertSame($expected, json_decode($this->db->getListProduit($quote, $restored), true)[0]['custom_taxes']);
        $this->expectException(\DomainException::class);
        $this->db->selectCompanyTaxes($this->company, 'devis', $f['quote'], []);
    }

    public static function customTaxModes(): array { return [['global'], ['canada']]; }

    public function testFrenchQuoteKeepsItsVatWhenTheProductHasLocalTaxes(): void {
        $f = $this->fixture();
        $tax = $this->db->saveCompanyTax($this->company, $this->owner, '', 'Local tax', '7');
        $this->db->selectCompanyTaxes($this->company, 'produit', $f['product'], [$tax]);
        $this->db->setBillingMode($this->company, $this->owner, 'france', 'both');
        $this->db->insertDevis($this->company);
        $quotes = json_decode($this->db->getDevis($this->company), true);
        $newQuote = max(array_column($quotes, 'id'));
        $this->db->insertProduitDevis($newQuote, $this->company);
        $read = fn ($id) => json_decode($this->db->getListProduit($id, $this->company), true)[0]['custom_taxes'];
        $this->assertSame([$tax], array_column($read($f['quote']), 'id'));
        $this->assertSame([], $read($newQuote));
        $this->expectException(\DomainException::class);
        $this->db->selectCompanyTaxes($this->company, 'devis', $newQuote, [$tax]);
    }

    public function testTaxSelectionCannotReferenceAnotherCompany(): void {
        $f = $this->fixture();
        $other = $this->db->createCompany($this->owner);
        $id = $this->db->saveCompanyTax($other, $this->owner, '', 'Local tax', '1');
        $this->expectException(\InvalidArgumentException::class);
        $this->db->selectCompanyTaxes($this->company, 'produit', $f['product'], [$id]);
    }

    public function testOnlyOwnerCanChangeTaxCatalog(): void {
        $this->expectException(\DomainException::class);
        $this->db->saveCompanyTax($this->company, 'other-user', '', 'Local tax', '1');
    }

    public function testRemovalOfTaxReferencedByProductIsRefused(): void {
        $f = $this->fixture();
        $id = $this->db->saveCompanyTax($this->company, $this->owner, '', 'Local tax', '0.000001');
        $this->db->selectCompanyTaxes($this->company, 'produit', $f['product'], [$id]);
        $this->expectException(\DomainException::class);
        $this->db->saveCompanyTax($this->company, $this->owner, $id, '', '', true);
    }

    public function testCanadianInvoiceKeepsItsTaxesThroughModeChangesAndRestore(): void {
        $this->assertSame('global', $this->db->requireRecord('configuration', $this->company, $this->company)['billing_mode']);
        $this->db->setBillingMode($this->company, $this->owner, 'canada', 'both');
        $f = $this->fixture();
        $this->db->gestion_update('produit', 'prix_unitaire', '1000', $f['product'], $this->company);
        $invoice = $this->db->insertFacture($this->company, $f['quote']);
        $this->db->setBillingMode($this->company, $this->owner, 'france', 'both');
        $this->db->lockDocument('facture', $invoice['id'], $this->company);
        $this->assertSame('canada', json_decode($this->db->getOneFacture($invoice['id'], $this->company), true)[0]['billing_mode']);
        $detail = json_decode($this->db->getListProduit($f['quote'], $this->company), true)[0]['tax_detail'];
        $this->assertSame(100000, $detail['net']);
        $this->assertSame([5000, 9975], array_column($detail['taxes'], 'cents'));
        $restored = $this->db->restoreBackup(BackupFormat::decode(json_encode($this->db->exportBackup($this->owner))), $this->owner)[0];
        $quote = json_decode($this->db->getDevis($restored), true)[0]['id'];
        $this->assertSame($detail, json_decode($this->db->getListProduit($quote, $restored), true)[0]['tax_detail']);
    }

    public function testQuebecDefaultAndLineOverridesUseSeparateTaxes(): void {
        $this->db->setBillingMode($this->company, $this->owner, 'canada', 'both');
        $f = $this->fixture();
        $this->db->gestion_update('produit', 'prix_unitaire', '100', $f['product'], $this->company);
        $read = fn () => json_decode($this->db->getListProduit($f['quote'], $this->company), true)[0]['tax_detail'];
        $this->assertSame([500, 998], array_column($read()['taxes'], 'cents'));
        $this->db->gestion_update('devis', 'quebec_tax', 'gst', $f['quote'], $this->company);
        $this->assertSame(['GST'], array_column($read()['taxes'], 'name'));
        $this->db->gestion_update('produit', 'quebec_tax', 'qst', $f['product'], $this->company);
        $this->assertSame(['QST'], array_column($read()['taxes'], 'name'));
        $this->db->gestion_update('produit_devis', 'quebec_tax', 'zero', $f['line'], $this->company);
        $this->assertSame(['treatment'=>'zero', 'net'=>10000, 'taxes'=>[]], $read());
    }

    public function testLogoDimensionsPersistAndSurviveBackupRestoration(): void {
        foreach (['logo_height', 'logo_header_height', 'logo_footer_height'] as $field) {
            $this->assertSame(0, (int)json_decode($this->db->getConfiguration($this->company), true)[0][$field]);
            $this->assertTrue($this->db->gestion_updateConfiguration($field, '180', $this->company));
        }
        $this->db->gestion_updateConfiguration('logo_width', '320', $this->company);
        $backup = $this->db->exportBackup($this->owner);
        $restored = $this->db->restoreBackup(BackupFormat::decode(json_encode($backup)), $this->owner);
        $config = json_decode($this->db->getConfiguration($restored[0]), true)[0];
        $this->assertSame(320, (int)$config['logo_width']);
        foreach (['logo_height', 'logo_header_height', 'logo_footer_height'] as $field) $this->assertSame(180, (int)$config[$field]);
        foreach ($backup['tables']['configuration'] as &$row) {
            unset($row['logo_height'], $row['logo_header_height'], $row['logo_footer_height']);
        }
        unset($row);
        $legacy = $this->db->restoreBackup(BackupFormat::decode(json_encode($backup)), $this->owner);
        $this->assertSame(0, (int)json_decode($this->db->getConfiguration($legacy[0]), true)[0]['logo_height']);
    }

    public function testInvalidLogoMaximumHeightIsRejected(): void {
        $this->expectException(\InvalidArgumentException::class);
        $this->db->gestion_updateConfiguration('logo_height', '601', $this->company);
    }

    public function testBackupRejectsInvalidLogoMaximumHeight(): void {
        $backup = $this->db->exportBackup($this->owner);
        $backup['tables']['configuration'][0]['logo_height'] = -1;
        $this->expectException(\InvalidArgumentException::class);
        BackupFormat::decode(json_encode($backup));
    }

    public function testRestoreRemapsEveryRelationWithoutReplacingOriginals(): void {
        $fixture = $this->fixture();
        $this->db->gestion_update('produit_devis', 'discount', '15', $fixture['line'], $this->company);
        $invoice = $this->db->insertFacture($this->company, $fixture['quote']);
        $backup = $this->db->exportBackup($this->owner);
        $tables = BackupFormat::decode(json_encode($backup));
        $restored = $this->db->restoreBackup($tables, $this->owner);
        $this->assertCount(1, $restored);
        $this->assertNotEquals($this->company, $restored[0]);
        $quotes = json_decode($this->db->getDevis($restored[0]), true);
        $this->assertCount(1, $quotes);
        $lines = json_decode($this->db->getListProduit($quotes[0]['id'], $restored[0]), true);
        $this->assertSame(15.0, (float)$lines[0]['discount']);
        $this->assertNotEquals($fixture['product'], $lines[0]['pid']);
        $this->assertCount(1, json_decode($this->db->getClients($this->company), true));
        $this->assertCount(1, json_decode($this->db->getFactures($restored[0]), true));
        $this->assertNotEquals($invoice['id'], json_decode($this->db->getFactures($restored[0]), true)[0]['id']);
    }

    public function testDuplicatedLockedQuoteIsEditableAndKeepsOrderedLines(): void {
        $f = $this->fixture();
        $this->db->gestion_update('produit_devis', 'discount', '10', $f['line'], $this->company);
        $invoice = $this->db->insertFacture($this->company, $f['quote']);
        $this->db->lockDocument('facture', $invoice['id'], $this->company);
        $this->assertTrue($this->db->gestion_duplicate('devis', $f['quote'], $this->company));
        $quotes = json_decode($this->db->getDevis($this->company), true);
        $copy = array_values(array_filter($quotes, fn ($q) => $q['id'] != $f['quote']))[0];
        $this->assertSame(0, (int)$copy['locked']);
        $lines = json_decode($this->db->getListProduit($copy['id'], $this->company), true);
        $this->assertCount(1, $lines);
        $this->assertSame(10.0, (float)$lines[0]['discount']);
        $this->assertTrue($this->db->gestion_update('produit_devis','quantite','5',$lines[0]['pdid'],$this->company));
    }

    public function testQuoteStaysEditableWithADraftInvoiceAndLegacyStandaloneLock(): void {
        $f = $this->fixture();
        $this->db->insertFacture($this->company, $f['quote']);
        $this->connection->executeStatement('UPDATE *PREFIX*gestion_devis SET locked = 1 WHERE id = ?', [$f['quote']]);
        $this->assertFalse($this->db->isQuoteLocked($f['quote'], $this->company));
        $this->assertSame(0, (int)json_decode($this->db->getDevis($this->company), true)[0]['locked']);
        $this->assertSame(0, (int)json_decode($this->db->getOneDevis($f['quote'], $this->company), true)[0]['locked']);
        $this->assertTrue($this->db->gestion_update('devis', 'comment', 'Still editable', $f['quote'], $this->company));
        $this->assertTrue($this->db->gestion_update('client', 'nom', 'Updated', $f['client'], $this->company));
        $this->assertTrue($this->db->gestion_updateConfiguration('entreprise', 'Updated company', $this->company));
    }

    public function testQuoteCannotBeLockedIndependently(): void {
        $f = $this->fixture();
        $this->expectException(\InvalidArgumentException::class);
        $this->db->lockDocument('devis', $f['quote'], $this->company);
    }

    public function testLockedInvoiceProtectsQuoteEvenIfItsStoredFlagIsReset(): void {
        $f = $this->fixture();
        $invoice = $this->db->insertFacture($this->company, $f['quote']);
        $this->db->lockDocument('facture', $invoice['id'], $this->company);
        $this->connection->executeStatement('UPDATE *PREFIX*gestion_devis SET locked = 0 WHERE id = ?', [$f['quote']]);
        $this->assertSame(1, (int)json_decode($this->db->getDevis($this->company), true)[0]['locked']);
        $this->assertSame(1, (int)json_decode($this->db->getOneDevis($f['quote'], $this->company), true)[0]['locked']);
        $this->expectException(\DomainException::class);
        $this->db->gestion_update('devis', 'comment', 'Blocked', $f['quote'], $this->company);
    }

    public function testDeletingDraftQuoteDoesNotLeaveOrphanLinesInBackup(): void {
        $f = $this->fixture();
        $this->db->gestion_delete('devis', $f['quote'], $this->company);
        $backup = BackupFormat::decode(json_encode($this->db->exportBackup($this->owner)));
        $this->assertSame([], $backup['produit_devis']);
    }

    public function testLockedInvoiceProtectsQuoteAndLinkedCatalogData(): void {
        $f = $this->fixture();
        $invoice = $this->db->insertFacture($this->company, $f['quote']);
        $this->db->lockDocument('facture', $invoice['id'], $this->company);
        $this->assertSame(1, (int)json_decode($this->db->getDevis($this->company), true)[0]['locked']);
        foreach ([['devis','num',$f['quote']], ['facture','date_paiement',$invoice['id']], ['facture','type_paiement',$invoice['id']], ['produit_devis','quantite',$f['line']], ['produit','prix_unitaire',$f['product']], ['client','nom',$f['client']]] as [$table,$column,$id]) {
            try { $this->db->gestion_update($table,$column,'2',$id,$this->company); $this->fail('Locked mutation accepted: ' . $table); }
            catch (\DomainException $e) { $this->assertNotEmpty($e->getMessage()); }
        }
    }

    /** @dataProvider issuerSnapshotCases */
    public function testLockedInvoiceAndQuoteKeepTheirIssuerAfterCompanyEdit(bool $legacy): void {
        $f = $this->fixture();
        $this->db->gestion_updateConfiguration('entreprise', 'Original', $this->company);
        $invoice = $this->db->insertFacture($this->company, $f['quote']);
        $this->db->lockDocument('facture', $invoice['id'], $this->company);
        if ($legacy) {
            foreach (['facture' => $invoice['id'], 'devis' => $f['quote']] as $table => $id) {
                $this->connection->executeStatement('UPDATE *PREFIX*gestion_' . $table . ' SET issuer_snapshot = NULL WHERE id = ?', [$id]);
            }
        }
        $this->db->gestion_updateConfiguration('entreprise', 'Updated', $this->company);
        foreach (['facture' => $invoice['id'], 'devis' => $f['quote']] as $table => $id) {
            $row = $this->db->requireRecord($table, $id, $this->company);
            self::assertSame('Original', json_decode($row['issuer_snapshot'], true)['entreprise']);
        }
        self::assertSame('Updated', json_decode($this->db->getConfiguration($this->company), true)[0]['entreprise']);
    }

    public function issuerSnapshotCases(): array {
        return ['newly locked' => [false], 'locked before upgrade' => [true]];
    }

    public function testLockedDocumentStatusesRemainEditableWithinTheCompany(): void {
        $f = $this->fixture();
        $invoice = $this->db->insertFacture($this->company, $f['quote']);
        $this->db->lockDocument('facture', $invoice['id'], $this->company);
        $this->assertTrue($this->db->gestion_update('devis', 'mentions', 'Accepté', $f['quote'], $this->company));
        $this->assertTrue($this->db->gestion_update('facture', 'status_paiement', 'Payé', $invoice['id'], $this->company));
        $this->assertSame('Accepté', $this->db->requireRecord('devis', $f['quote'], $this->company)['mentions']);
        $this->assertSame('Payé', $this->db->requireRecord('facture', $invoice['id'], $this->company)['status_paiement']);
        $this->assertSame(1, (int)$this->db->requireRecord('facture', $invoice['id'], $this->company)['locked']);
        $changes = json_decode($this->db->history($this->company)[0]['changes'], true);
        $this->assertSame('status_paiement', $changes['field']);
        $this->assertSame('Payé', $changes['after']);

        $this->db->createCompany($this->owner . '-other');
        $otherCompany = (int)$this->db->getCompaniesOwner($this->owner . '-other')[0]['id'];
        $this->expectException(\InvalidArgumentException::class);
        $this->db->gestion_update('facture', 'status_paiement', 'Pending', $invoice['id'], $otherCompany);
    }

    public function testOnlyTheSelectedDraftInvoiceServiceDateChanges(): void {
        $quote = $this->fixture()['quote'];
        $this->db->gestion_update('devis', 'date', '2028-01-15', $quote, $this->company);
        $id = $this->db->insertFacture($this->company, $quote, '2028-03-15')['id'];
        $other = $this->db->insertFacture($this->company, $quote)['id'];
        $issued = $this->db->requireRecord('facture', $id, $this->company)['issued_on'];

        self::assertTrue($this->db->gestion_update('facture', 'date', '2028-02-29', $id, $this->company));
        $invoice = json_decode($this->db->getOneFacture($id, $this->company))[0];
        self::assertSame('2028-02-29', $invoice->date);
        self::assertSame($issued, $invoice->issued_on);
        self::assertSame('2028-03-15', $invoice->date_paiement);
        self::assertSame('2028-01-15', $this->db->requireRecord('devis', $quote, $this->company)['date']);
        self::assertSame('2028-01-15', $this->db->requireRecord('facture', $other, $this->company)['date']);
        self::assertFalse($this->db->gestion_update('facture', 'issued_on', '2028-02-01', $id, $this->company));

        $this->db->lockDocument('facture', $id, $this->company);
        $this->expectException(\DomainException::class);
        $this->db->gestion_update('facture', 'date', '2028-03-01', $id, $this->company);
    }

    public function testEditingLegacyDraftKeepsTheOriginalIssueDate(): void {
        $id = $this->db->insertFacture($this->company, $this->fixture()['quote'])['id'];
        $this->connection->executeStatement(
            'UPDATE *PREFIX*gestion_facture SET issued_on = NULL, date = ? WHERE id = ?', ['2026-01-31', $id]
        );
        $this->db->gestion_update('facture', 'date', '2026-02-01', $id, $this->company);
        $this->db->gestion_update('facture', 'date', '2026-02-02', $id, $this->company);
        $row = $this->db->requireRecord('facture', $id, $this->company);
        self::assertSame('2026-01-31', $row['issued_on']);
        self::assertSame('2026-02-02', $row['date']);
    }

    public function testDraftInvoiceRejectsInvalidServiceDatesAndEditsFromAnotherCompany(): void {
        $id = $this->db->insertFacture($this->company, $this->fixture()['quote'])['id'];
        $before = $this->db->requireRecord('facture', $id, $this->company);
        foreach (['', '2026-02-29', '0000-01-01', '2026-1-31', '31/01/2026', '<b>2026-01-31</b>'] as $date) {
            try {
                $this->db->gestion_update('facture', 'date', $date, $id, $this->company);
                self::fail('Accepted an invalid service date: ' . $date);
            } catch (\InvalidArgumentException $e) {
                self::assertNotEmpty($e->getMessage());
            }
        }
        self::assertSame($before, $this->db->requireRecord('facture', $id, $this->company));
        $other = (int)$this->db->createCompany($this->owner . '-other');
        $this->expectException(\InvalidArgumentException::class);
        $this->db->gestion_update('facture', 'date', '2026-02-01', $id, $other);
    }

    public function testQuebecInvoiceKeepsIssueDateAndLocalPaymentMeansWithItsQuote(): void {
        $this->db->setBillingMode($this->company, $this->owner, 'canada', 'both');
        $f = $this->fixture();
        $this->db->gestion_update('devis', 'date', '2020-02-29', $f['quote'], $this->company);
        $this->db->setBillingMode($this->company, $this->owner, 'france', 'both');
        $id = $this->db->insertFacture($this->company, $f['quote'], '2030-01-15')['id'];
        $invoice = json_decode($this->db->getOneFacture($id, $this->company))[0];
        $this->assertSame((new \DateTimeImmutable())->format('Y-m-d'), $invoice->issued_on);
        $this->assertSame('2020-02-29', $invoice->date);
        $this->assertSame('2030-01-15', $invoice->date_paiement);
        $this->assertSame('30', $invoice->type_paiement);
        $this->db->gestion_update('facture', 'type_paiement', 'interac', $id, $this->company);
        $this->db->lockDocument('facture', $id, $this->company);
        $this->assertSame('interac', json_decode($this->db->getFactures($this->company))[0]->type_paiement);
        $this->assertSame('', $this->db->requireRecord('produit', $f['product'], $this->company)['description']);
        $this->assertSame('', $this->db->requireRecord('client', $f['client'], $this->company)['legal_one']);
    }

    public function testTransfersUseSepaWithHistoricalInvoiceCodesPreserved(): void {
        $f = $this->fixture();
        $invoice = $this->db->insertFacture($this->company, $f['quote'])['id'];
        $this->assertSame('58', $this->db->requireRecord('facture', $invoice, $this->company)['type_paiement']);
        $this->db->gestion_update('facture', 'type_paiement', 'Virement', $invoice, $this->company);
        $this->assertSame('58', $this->db->requireRecord('facture', $invoice, $this->company)['type_paiement']);

        $this->connection->executeStatement('UPDATE *PREFIX*gestion_facture SET type_paiement = ? WHERE id = ?', ['30', $invoice]);
        $this->assertSame('58', json_decode($this->db->getFactures($this->company), true)[0]['type_paiement']);
        $this->db->lockDocument('facture', $invoice, $this->company);
        $this->assertSame('58', $this->db->requireRecord('facture', $invoice, $this->company)['type_paiement']);

        $this->connection->executeStatement('UPDATE *PREFIX*gestion_facture SET type_paiement = ? WHERE id = ?', ['30', $invoice]);
        $this->db->lockDocument('facture', $invoice, $this->company);
        $this->assertSame('30', $this->db->requireRecord('facture', $invoice, $this->company)['type_paiement']);
    }

    public function testReferencedProductCannotBeDeleted(): void {
        $f = $this->fixture();
        $this->expectException(\DomainException::class);
        $this->db->gestion_delete('produit',$f['product'],$this->company);
    }

    public function testChangesAreAttributedAndContainOldAndNewValue(): void {
        $f = $this->fixture();
        $this->db->gestion_update('produit', 'prix_unitaire', '12.50', $f['product'], $this->company);
        $history = $this->db->history($this->company);
        $this->assertNotEmpty($history);
        $this->assertSame($this->owner, $history[0]['actor']);
        $changes = json_decode($history[0]['changes'], true);
        $this->assertSame('prix_unitaire', $changes['field']);
        $this->assertSame('12.50', $changes['after']);
        $this->assertSame(0.0, (float)$changes['before']);
    }

    public function testRestoreFailureRollsBackPreviouslyInsertedCompany(): void {
        $this->fixture();
        $tables = $this->db->exportBackup($this->owner)['tables'];
        // Force a schema constraint violation after the new company was inserted.
        $tables['devis'][0]['locked'] = null;
        $before = $this->db->getCompaniesOwner($this->owner);
        try { $this->db->restoreBackup($tables, $this->owner); $this->fail('Restore should fail.'); }
        catch (\Throwable $e) { $this->assertSame($before, $this->db->getCompaniesOwner($this->owner)); }
    }

    public function testBackupDoesNotExportProviderCredentials(): void {
        $this->connection->executeStatement('UPDATE *PREFIX*gestion_configuration SET einvoice_provider_config = ? WHERE id = ?', ['{"client_secret":"do-not-export"}', $this->company]);
        $backup = $this->db->exportBackup($this->owner);
        $this->assertStringNotContainsString('do-not-export', json_encode($backup));
        $this->assertArrayNotHasKey('einvoice_provider_config', $backup['tables']['configuration'][0]);
    }

    public function testExportDoesNotIncludeAnotherOwner(): void {
        $this->db->createCompany('other-test-owner');
        $this->assertCount(1, $this->db->exportBackup($this->owner)['tables']['configuration']);
    }
}
