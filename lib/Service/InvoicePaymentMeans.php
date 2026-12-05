<?php

declare(strict_types=1);

namespace OCA\Gestion\Service;

final class InvoicePaymentMeans {
    public const SEPA = '58';

    public static function normalizeTransfer(string $value, ?string $mode = null): string {
        return match (strtolower(trim($value))) {
            self::SEPA, 'sepa credit transfer', 'virement sepa' => self::SEPA,
            '30', 'bank', 'bank transfer', 'credit transfer',
            'virement', 'virement bancaire', 'transfert' => $mode === 'canada' ? '30' : self::SEPA,
            default => $value,
        };
    }
}
