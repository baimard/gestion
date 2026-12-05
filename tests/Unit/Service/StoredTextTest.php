<?php

declare(strict_types=1);

namespace OCA\Gestion\Tests\Unit\Service;

use OCA\Gestion\Service\StoredText;
use PHPUnit\Framework\TestCase;

final class StoredTextTest extends TestCase {
    public function testAccentsFromOlderEditors(): void {
        $this->assertSame("Délai, échéance, à Noël, cœur et île.", StoredText::decode(
            'D\\&eacute;lai, &amp;eacute;ch&amp;amp;eacute;ance, &#224; No&#xEB;l, c&oelig;ur et île.'
        ));
        $this->assertSame('C:\\Devis & pièces', StoredText::decode('C:\\Devis &amp; pi&egrave;ces'));
        $this->assertSame('texte &lt;em&gt;', StoredText::decode('texte &amp;lt;em&amp;gt;'));
        $this->assertSame('A &amp; B', StoredText::recoverLetters('A &amp; B'));
    }

    public function testLineBreaksAndLiteralMarkup(): void {
        $this->assertSame("Début\n\nfin", StoredText::multiline('D&eacute;but<br><br />fin'));
        $this->assertSame('<br>', StoredText::multiline('&lt;br&gt;'));
        $this->assertSame("Délai\n\n5 % & <em>note</em>", StoredText::multiline(
            htmlentities("Délai\n\n5 % & <em>note</em>", ENT_QUOTES, 'UTF-8')
        ));
    }
}
