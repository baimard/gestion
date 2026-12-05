<?php

namespace OCA\Gestion\Service;

final class ElectronicInvoiceIdentifiers {
	public static function extractDigits(string $value, string $identifier): string {
		$digits = self::fieldDigits($value, $identifier);
		if ($digits !== '') return $digits;
		// Older prefixed fields also accepted other separators.
		if (!preg_match('/^\s*' . preg_quote($identifier, '/') . '\s*:\s*(.*)$/iu', $value, $matches)) {
			return '';
		}

		return preg_replace('/\D+/', '', $matches[1]);
	}

	/** Recognize a complete registration field without consuming unrelated free text. */
	public static function fieldDigits(string $value, string $identifier): string {
		if (!preg_match('/^\s*(?:' . preg_quote($identifier, '/') . '\s*:\s*)?([0-9][0-9\s.-]*)\s*$/iuD', $value, $matches)) return '';
		$digits = preg_replace('/[^0-9]/', '', $matches[1]);
		return self::isUsableIdentifier($digits, $identifier === 'SIRET' ? 14 : 9) ? $digits : '';
	}

	public static function documentLine(string $value, string $identifier): string {
		// Keep historical wording and spacing if the user already supplied a label.
		if (self::fieldDigits($value, $identifier) !== '' && !str_contains($value, ':')) {
			return $identifier . ' : ' . $value;
		}
		return $value;
	}

	public static function sirenFrom(string $value): string {
		$digits = preg_replace('/\D+/', '', $value);

		if (strlen($digits) === 14) {
			$digits = substr($digits, 0, 9);
		}

		return self::isUsableIdentifier($digits, 9) ? $digits : '';
	}

	public static function siretFrom(string $value): string {
		$digits = preg_replace('/\D+/', '', $value);

		return self::isUsableIdentifier($digits, 14) ? $digits : '';
	}

	private static function isUsableIdentifier(string $digits, int $length): bool {
		return strlen($digits) === $length && preg_match('/[1-9]/', $digits) === 1;
	}
}
