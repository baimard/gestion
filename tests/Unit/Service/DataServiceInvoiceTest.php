<?php
namespace OCA\Gestion\Tests\Unit\Service;

use OCA\Gestion\Db\Bdd;
use OCA\Gestion\Service\DataService;
use OCP\ISession;
use PHPUnit\Framework\TestCase;

class DataServiceInvoiceTest extends TestCase {
	private function service(Bdd $database): DataService {
		$session = $this->createMock(ISession::class);
		$session->method('get')->with('CurrentCompany')->willReturn(3);
		$database->method('getCompaniesList')->with('test-user')->willReturn([['id' => 3]]);
        return new DataService($database, $session, 'test-user');
	}

	public function testInvoicePaymentConfigurationRemainsEditable(): void {
		$database = $this->createMock(Bdd::class);
		$database->expects($this->once())
			->method('gestion_update')
			->with('facture', 'type_paiement', '58', 9, 3)
			->willReturn(true);

		$this->assertTrue($this->service($database)->update('facture', 'type_paiement', '58', 9));
	}

	public function testInvoiceServiceDateCanBeEditedInCurrentCompany(): void {
		$database = $this->createMock(Bdd::class);
		$database->expects($this->once())
			->method('gestion_update')
			->with('facture', 'date', '2028-02-29', 9, 3)
			->willReturn(true);

		$this->assertTrue($this->service($database)->update('facture', 'date', '2028-02-29', 9));
	}

	public function testInvoiceIssueDateNumberAndQuoteCannotBeEdited(): void {
		$database = $this->createMock(Bdd::class);
		$database->expects($this->never())->method('gestion_update');

		$this->assertFalse($this->service($database)->update('facture', 'issued_on', '2028-02-29', 9));
		$this->assertFalse($this->service($database)->update('facture', 'num', 'Changed', 9));
		$this->assertFalse($this->service($database)->update('facture', 'id_devis', '12', 9));
	}

	public function testInvoiceCannotBeDuplicated(): void {
		$database = $this->createMock(Bdd::class);
		$database->expects($this->never())->method('gestion_duplicate');

		$response = $this->service($database)->duplicate('facture', 9);
		$this->assertSame(403, $response->getStatus());
	}
}
