<?php

namespace OCA\Gestion\Tests\Unit\Service;

use OCA\Gestion\Service\ElectronicInvoiceIdentifiers;
use PHPUnit\Framework\TestCase;

class ElectronicInvoiceIdentifiersTest extends TestCase {
	public function testCompanyIdentifiersAcceptUnprefixedDigitsOnlyAtTheExpectedLength(): void {
		$this->assertSame('12345678901234', ElectronicInvoiceIdentifiers::extractDigits('123 456 789 01234', 'SIRET'));
		$this->assertSame('123456789', ElectronicInvoiceIdentifiers::extractDigits('123456789', 'SIREN'));
		$this->assertSame('', ElectronicInvoiceIdentifiers::extractDigits('123456789', 'SIRET'));
		$this->assertSame('', ElectronicInvoiceIdentifiers::extractDigits('12345678901234', 'SIREN'));
	}

	public function testOnlyCompleteFrenchRegistrationFieldsAreReformatted(): void {
		$this->assertSame('01234567800019', ElectronicInvoiceIdentifiers::fieldDigits("SIRET : 012 345 678 00019", 'SIRET'));
		$this->assertSame('', ElectronicInvoiceIdentifiers::fieldDigits('SIRET : dossier 01234567800019', 'SIRET'));
		$this->assertSame('SIREN : 012345678', ElectronicInvoiceIdentifiers::documentLine('012345678', 'SIREN'));
		$this->assertSame('SIREN: 012 345 678', ElectronicInvoiceIdentifiers::documentLine('SIREN: 012 345 678', 'SIREN'));
		$this->assertSame('Association loi 1901', ElectronicInvoiceIdentifiers::documentLine('Association loi 1901', 'SIRET'));
	}

	public function testExtractsOnlySiretDigits(): void {
		$this->assertSame(
			'12345678901234',
			ElectronicInvoiceIdentifiers::extractDigits('SIRET : 123 456 789 012 34', 'SIRET')
		);
	}

	public function testExtractsOnlySirenDigitsCaseInsensitively(): void {
		$this->assertSame(
			'123456789',
			ElectronicInvoiceIdentifiers::extractDigits('siren: 123 456 789', 'SIREN')
		);
	}

	public function testIgnoresFieldWithoutExpectedPrefix(): void {
		$this->assertSame(
			'',
			ElectronicInvoiceIdentifiers::extractDigits('RCS : 123 456 789', 'SIRET')
		);
	}

	public function testIgnoresAFieldUsingTheOtherIdentifier(): void {
		$this->assertSame(
			'',
			ElectronicInvoiceIdentifiers::extractDigits('SIREN : 123 456 789', 'SIRET')
		);
	}

	public function testBuildsSirenFromSirenOrSiret(): void {
		$this->assertSame('493845341', ElectronicInvoiceIdentifiers::sirenFrom('493845341'));
		$this->assertSame('493845341', ElectronicInvoiceIdentifiers::sirenFrom('493 845 341 00038'));
	}

	public function testRejectsAnAllZeroSiren(): void {
		$this->assertSame('', ElectronicInvoiceIdentifiers::sirenFrom('000000000'));
	}

	public function testBuildsOnlyFourteenDigitSiret(): void {
		$this->assertSame('49384534100038', ElectronicInvoiceIdentifiers::siretFrom('493 845 341 00038'));
		$this->assertSame('', ElectronicInvoiceIdentifiers::siretFrom('493845341'));
	}
}
