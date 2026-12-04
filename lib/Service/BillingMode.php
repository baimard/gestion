<?php

declare(strict_types=1);

namespace OCA\Gestion\Service;

final class BillingMode {
    private const SELECTABLE_MODES = ['global', 'france', 'canada'];

    public static function check(string $mode): void {
        if (!in_array($mode, self::SELECTABLE_MODES, true)) {
            throw new \InvalidArgumentException('Unknown billing mode.');
        }
    }

    public static function allowsFacturX(?string $mode): bool {
        return $mode === 'legacy' || $mode === 'france';
    }

    public static function checkQuebecTax(string $tax, bool $allowInherit): void {
        if (!in_array($tax, ['both', 'gst', 'qst', 'zero', 'exempt'], true)
            && !($allowInherit && $tax === 'inherit')) {
            throw new \InvalidArgumentException('Unknown Québec tax treatment.');
        }
    }
}
