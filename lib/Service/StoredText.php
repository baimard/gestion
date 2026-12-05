<?php

declare(strict_types=1);

namespace OCA\Gestion\Service;

final class StoredText {
    /** Read a legacy text field. Escape the result for its actual output context. */
    public static function decode(string $value): string {
        return html_entity_decode(self::recoverLetters($value), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Old rich-text editors stored explicit line breaks. New forms submit plain newlines. */
    public static function multiline(string $value): string {
        return self::decode(preg_replace('~<br\s*/?>~i', "\n", $value));
    }

    /** Read previously encoded letters even in fields that now store plain Unicode. */
    public static function recoverLetters(string $value): string {
        if (!str_contains($value, '&')) return $value;
        // Older forms could save an already encoded accent on each visit.
        return preg_replace_callback(
            '~\\\\?&(?:amp;)*+([a-zA-Z][a-zA-Z0-9]{1,31}|#[0-9]{1,7}|#[xX][a-fA-F0-9]{1,6});~',
            static function (array $match): string {
                $letter = html_entity_decode('&' . $match[1] . ';', ENT_QUOTES | ENT_HTML5, 'UTF-8');
                return strlen($letter) > 1 && preg_match('/^\p{L}$/uD', $letter)
                    ? $letter : $match[0];
            },
            $value
        );
    }
}
