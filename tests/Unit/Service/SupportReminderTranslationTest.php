<?php
namespace OCA\Gestion\Tests\Unit\Service;

use PHPUnit\Framework\TestCase;

class SupportReminderTranslationTest extends TestCase {
    public function testEveryCatalogTranslatesTheReminder(): void {
        $app = dirname(__DIR__, 3);
        $template = file_get_contents("$app/templates/content/supportReminder.php");
        $script = file_get_contents("$app/src/js/modules/supportReminder.js");
        preg_match_all("/\\bt\\((?:'gestion', )?'([^']+)'\\)/", $template . $script, $matches);
        $this->assertNotEmpty($matches[1]);
        foreach (glob("$app/l10n/*.json") as $file) {
            $catalog = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR)['translations'];
            foreach ($matches[1] as $key) {
                $this->assertNotEmpty($catalog[$key], "$file lacks $key");
            }
        }
    }
}
