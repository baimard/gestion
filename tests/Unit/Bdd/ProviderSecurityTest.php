<?php
namespace OCA\Gestion\Tests\Unit\Bdd;
use OCA\Gestion\Db\Bdd;
use OCA\Gestion\Service\FileService;
use OCA\Gestion\Service\ElectronicInvoiceProviderService;
use OCA\Gestion\Service\DataService;
use OCA\Gestion\Service\CompanyService;
use OCP\IL10N;
use OCP\Security\ICrypto;
use OCP\Server;
use OCA\Gestion\Migration\Version36000Date20261121110000;
use OCP\Migration\IOutput;
use OCP\ISession;
use OCP\IUserManager;
use PHPUnit\Framework\TestCase;
class ProviderSecurityTest extends TestCase {
    private $connection;
    private Bdd $db;
    private int $company;
    private string $owner;
    private array $credentials = ['client_id'=>'fixture-id','client_secret'=>'never-return-this-secret','customer_id'=>'fixture-customer','base_url'=>'https://api.example.com','auth_url'=>'https://auth.example.com/token'];
    protected function setUp(): void {
        $this->connection = \OCP\Server::get(\OCP\IDBConnection::class);
        $this->connection->beginTransaction();
        $l = $this->createMock(IL10N::class);
        $this->owner = 'security-test-'.bin2hex(random_bytes(6));
        $this->db = new Bdd($this->connection, $l, $this->owner, null, $this->createStub(FileService::class));
        $this->db->createCompany($this->owner, 'france');
        $this->company = (int)$this->db->getCompaniesOwner($this->owner)[0]['id'];
    }
    protected function tearDown(): void { $this->connection->rollBack(); }
    private function session(): ISession {
        $session = $this->createMock(ISession::class);
        $session->method('get')->with('CurrentCompany')->willReturn($this->company);
        return $session;
    }
    private function provider(string $user): ElectronicInvoiceProviderService {
        return new ElectronicInvoiceProviderService($this->connection, $this->session(), $this->db, $user, Server::get(ICrypto::class));
    }
    private function storedConfiguration(): string {
        $q = $this->connection->getQueryBuilder();
        return $q->select('einvoice_provider_config')->from('gestion_configuration')
            ->where($q->expr()->eq('id', $q->createNamedParameter($this->company)))
            ->executeQuery()->fetchOne();
    }

    public function testObsoleteProviderIsRemovedOnUpgrade(): void {
        $q = $this->connection->getQueryBuilder();
        $q->update('gestion_configuration')
            ->set('einvoice_provider', $q->createNamedParameter('iopole'))
            ->set('einvoice_provider_config', $q->createNamedParameter(json_encode($this->credentials)))
            ->where($q->expr()->eq('id', $q->createNamedParameter($this->company)))->executeStatement();
        $migration = new Version36000Date20261121110000($this->connection, Server::get(ICrypto::class));
        $output = $this->createMock(IOutput::class);
        $migration->postSchemaChange($output, static fn () => null, []);
        $encrypted = $this->storedConfiguration();
        $this->assertStringNotContainsString($this->credentials['client_secret'], $encrypted);
        $migration->postSchemaChange($output, static fn () => null, []);
        $this->assertSame($encrypted, $this->storedConfiguration());
        $cleanup = new \OCA\Gestion\Migration\Version40000Date20261205010000($this->connection);
        $cleanup->postSchemaChange($output, static fn () => null, []);
        self::assertSame('', $this->storedConfiguration());
        $this->assertFalse($this->provider($this->owner)->getCurrentConfiguration()['configured']);
    }

    public function testQontoKeyIsRedactedAndBoundToCurrentFranceCompany(): void {
        $service = $this->provider($this->owner);
        $response = $service->saveCurrentConfiguration('qonto', ['login'=>'fixture-org', 'client_secret'=>'fixture-only-key'], $this->company);
        self::assertTrue($response['secretStored']);
        self::assertFalse($response['credentials']['bank_read']);
        self::assertArrayNotHasKey('client_secret', $response['credentials']);
        self::assertStringNotContainsString('fixture-only-key', $this->storedConfiguration());
        self::assertStringNotContainsString('fixture-only-key', json_encode($this->db->history($this->company)));
        $service->saveCurrentConfiguration('qonto', ['login'=>'fixture-org', 'client_secret'=>'', 'bank_read'=>true], $this->company);
        self::assertSame('fixture-only-key', $service->requireQontoAccess($this->company)['client_secret']);
        $this->db->addShareUser($this->company, 'fixture-member');
        self::assertSame([], $this->provider('fixture-member')->getCurrentConfiguration()['credentials']);
        $this->expectException(\DomainException::class);
        $this->provider('fixture-member')->requireQontoAccess($this->company);
    }

    public function testForeignLockedInvoiceCannotBeSentOrReadThroughQonto(): void {
        $otherOwner = $this->owner . '-other';
        $this->db->createCompany($otherOwner, 'france');
        $other = (int)$this->db->getCompaniesOwner($otherOwner)[0]['id'];
        $this->db->insertDevis($other);
        $quote = json_decode($this->db->getDevis($other), true)[0];
        $invoice = $this->db->insertFacture($other, (int)$quote['id']);
        $id = (int)$invoice['id'];
        $this->db->lockDocument('facture', $id, $other);
        $http = $this->createMock(\OCP\Http\Client\IClientService::class);
        $http->expects(self::never())->method('newClient');
        $service = new \OCA\Gestion\Service\QontoDelivery($this->connection, new \OCA\Gestion\Service\QontoApi($http),
            $this->createMock(\OCA\Gestion\Service\PdfService::class), new DataService($this->db, $this->session(), $this->owner));
        foreach ([true, false] as $send) {
            try { $service->process([], $this->company, $id, $send); self::fail('Expected denial.'); }
            catch (\DomainException $e) { self::assertSame('A finalized France invoice is required.', $e->getMessage()); }
        }
        self::assertSame(1, (int)$this->db->requireRecord('facture', $id, $other)['locked']);
    }

    public function testStaleCompanyCannotOverwriteQontoKey(): void {
        $service = $this->provider($this->owner);
        $this->expectException(\DomainException::class);
        $service->saveCurrentConfiguration('qonto', ['login'=>'fixture-org', 'client_secret'=>'fixture-only-key'], $this->company + 1);
    }

    public function testDataAccessWithoutIdentityFailsClosed(): void {
        $service = new DataService($this->db, $this->session());
        $this->expectException(\DomainException::class);
        $service->getClients();
    }
    public function testRevokedShareCannotListOtherSharedUsers(): void {
        $service = new CompanyService($this->db, 'revoked-security-user', $this->session(), $this->createMock(IUserManager::class), $this->createMock(\OCP\Config\IUserConfig::class));
        $this->expectException(\DomainException::class);
        $service->getShareUsers();
    }
}
