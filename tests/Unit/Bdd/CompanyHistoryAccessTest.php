<?php
namespace OCA\Gestion\Tests\Unit\Bdd;

use OCA\Gestion\Db\Bdd;
use OCA\Gestion\Service\FileService;
use OCA\Gestion\Service\DataService;
use OCP\IL10N;
use OCP\ISession;
use PHPUnit\Framework\TestCase;

class CompanyHistoryAccessTest extends TestCase {
    private $connection;
    private Bdd $db;
    private string $owner;
    private string $other;
    private int $company;
    private int $foreignCompany;

    protected function setUp(): void {
        $this->connection = \OCP\Server::get(\OCP\IDBConnection::class);
        $this->connection->beginTransaction();
        $this->owner = 'history-owner-' . bin2hex(random_bytes(6));
        $this->other = 'history-other-' . bin2hex(random_bytes(6));
        $this->db = new Bdd($this->connection, $this->createMock(IL10N::class), $this->owner, null, $this->createStub(FileService::class));
        foreach ([$this->owner, $this->other] as $user) $this->db->createCompany($user);
        $this->company = (int)$this->db->getCompaniesOwner($this->owner)[0]['id'];
        $this->foreignCompany = (int)$this->db->getCompaniesOwner($this->other)[0]['id'];
        $this->db->recordHistory($this->company, 'test', 'client', 1, ['marker' => 'own-company']);
        $this->db->recordHistory($this->foreignCompany, 'test', 'client', 2, ['marker' => 'foreign-company']);
    }
    protected function tearDown(): void { $this->connection->rollBack(); }
    private function service(string $user, int $company): DataService {
        $session = $this->createMock(ISession::class);
        $session->method('get')->with('CurrentCompany')->willReturn($company);
        return new DataService($this->db, $session, $user);
    }
    public function testOnlyExactOwnerCanDeleteCompanyAndClients(): void {
        $owner = '0' . random_int(1000000, 9999999);
        $other = substr($owner, 1);
        $this->db->createCompany($owner);
        $id = (int)$this->db->getCompaniesOwner($owner)[0]['id'];
        $this->db->addShareUser($id, $other);
        $this->db->insertClient($id);
        self::assertFalse($this->db->deleteCompany($id, $other));
        self::assertCount(1, json_decode($this->db->getClients($id), true));
        self::assertTrue($this->db->deleteCompany($id, $owner));
        self::assertSame([], json_decode($this->db->getClients($id), true));
        self::assertSame([], $this->db->getCompaniesOwner($owner));
    }

    public function testSaveFolderAndTemplatesBelongToTheSelectedCompany(): void {
        $service = $this->service($this->owner, $this->company);
        $foreign = $this->db->requireRecord('configuration', $this->foreignCompany, $this->foreignCompany);
        $service->updateConfiguration('path', '/company-documents', $this->company);
        self::assertSame('/company-documents', $this->db->requireRecord('configuration', $this->company, $this->company)['path']);
        try {
            $service->updateConfiguration('path', '/stale', $this->foreignCompany);
            self::fail('Expected stale company rejection.');
        } catch (\DomainException) {}
        $companies = $this->createMock(\OCA\Gestion\Service\CompanyService::class);
        $companies->method('getCurrentCompany')->willReturn($this->company);
        $companies->method('ownsCompany')->with($this->company)->willReturn(true);
        $templates = new \OCA\Gestion\Service\DocumentTemplateService($this->db, $companies, $this->createMock(IL10N::class), $this->owner);
        $layout = \OCA\Gestion\Service\DocumentTemplatePolicy::defaultLayout('quote');
        $templates->save('quote', $layout, '', $this->company);
        try {
            $templates->save('invoice', $layout, '', $this->foreignCompany);
            self::fail('Expected stale company rejection.');
        } catch (\DomainException) {}
        self::assertEquals($layout, $templates->forDocument('quote')['layout']);
        self::assertSame($foreign, $this->db->requireRecord('configuration', $this->foreignCompany, $this->foreignCompany));
    }

    /** @dataProvider snapshotOrigins */
    public function testTemplatesFollowDraftsAndPreserveFinalizedDocuments(bool $alreadyFinalizedIn401): void {
        $companies = $this->createMock(\OCA\Gestion\Service\CompanyService::class);
        $companies->method('getCurrentCompany')->willReturn($this->company);
        $companies->method('ownsCompany')->willReturn(true);
        $templates = new \OCA\Gestion\Service\DocumentTemplateService($this->db, $companies, $this->createMock(IL10N::class), $this->owner);
        $this->db->insertDevis($this->company);
        $quote = (int)json_decode($this->db->getDevis($this->company))[0]->id;
        $first = (int)$this->db->insertFacture($this->company, $quote)['id'];
        $draft = (int)$this->db->insertFacture($this->company, $quote)['id'];
        $original = $templates->save('invoice', [], '.block-products { color: #123; }');
        $this->db->lockDocument('facture', $first, $this->company);
        if ($alreadyFinalizedIn401) {
            $this->connection->executeStatement('UPDATE *PREFIX*gestion_facture SET template_snapshot = NULL WHERE id = ?', [$first]);
            $this->connection->executeStatement('UPDATE *PREFIX*gestion_devis SET template_snapshot = NULL WHERE id = ?', [$quote]);
        }
        $latest = $templates->save('invoice', [], '.block-products { color: #456; }');
        $templates->save('quote', [], '.block-products { color: #abc; }');
        $read = fn (int $id): object => json_decode($this->db->getOneFacture($id, $this->company))[0];
        self::assertSame($latest['css'], $templates->forDocument('invoice', $read($draft))['css']);
        self::assertSame($original['css'], $templates->forDocument('invoice', $read($first))['css']);
        $finalQuote = json_decode($this->db->getOneDevis($quote, $this->company))[0];
        self::assertSame('', $templates->forDocument('quote', $finalQuote)['css']);
        $history = $this->db->history($this->company);
        $this->db->lockDocument('facture', $first, $this->company);
        self::assertSame($history, $this->db->history($this->company));
    }

    public function snapshotOrigins(): array {
        return [['alreadyFinalizedIn401' => false], ['alreadyFinalizedIn401' => true]];
    }

    public function testHistoryContainsOnlyTheCurrentAuthorizedCompany(): void {
        $history = $this->service($this->owner, $this->company)->history();
        $this->assertNotEmpty($history);
        foreach ($history as $row) $this->assertSame($this->company, (int)$row['id_configuration']);
        $this->assertStringNotContainsString('foreign-company', json_encode($history));
    }
    public function testForgedCompanyInSessionCannotExposeAnotherCompanyHistory(): void {
        $this->expectException(\DomainException::class);
        $this->service($this->owner, $this->foreignCompany)->history();
    }
    public function testSharedCompanyHistoryWorksUntilAccessIsRevoked(): void {
        $this->db->addShareUser($this->company, $this->other);
        $service = $this->service($this->other, $this->company);
        $this->assertNotEmpty($service->history());
        $this->db->delShareUser($this->company, $this->other);
        $this->expectException(\DomainException::class);
        $service->history();
    }
}
