<?php
namespace OCA\Gestion\Tests\Unit\Service;

use OCP\L10N\IFactory;
use OCP\Server;
use PHPUnit\Framework\TestCase;

class SupportReminderTranslationTest extends TestCase {
    public function testReminderTranslationsAndNextcloudFallback(): void {
        $app = dirname(__DIR__, 3);
        $template = file_get_contents("$app/templates/content/supportReminder.php");
        $script = file_get_contents("$app/src/js/modules/supportReminder.js");
        preg_match_all("/\\bt\\((?:'gestion', )?'([^']+)'\\)/", $template . $script, $matches);
        $this->assertNotEmpty($matches[1]);
        // The two maintained PO files must include the complete reminder.
        foreach (['fr', 'de'] as $language) {
            $po = file_get_contents("$app/translationfiles/$language/gestion.po");
            foreach ($matches[1] as $key) {
                $this->assertMatchesRegularExpression('/^msgid "' . preg_quote($key, '/') . '"\Rmsgstr "[^"]+"/m', $po);
            }
        }
        // Transifex also exports partial catalogs. Check the actual Nextcloud
        // rendering, including its source-language fallback for missing keys.
        $factory = Server::get(IFactory::class);
        foreach (glob("$app/l10n/*.json") as $file) {
            $catalog = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR)['translations'];
            $l = $factory->get('gestion', basename($file, '.json'));
            foreach ($matches[1] as $key) {
                $value = $l->t($key);
                $this->assertNotEmpty(trim($value), "$file has an empty translation for $key");
                $this->assertSame($catalog[$key] ?? $key, $value, "$file renders $key incorrectly");
            }
        }
    }
}
