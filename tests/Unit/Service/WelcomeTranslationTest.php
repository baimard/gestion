<?php
namespace OCA\Gestion\Tests\Unit\Service;

use OCP\L10N\IFactory;
use OCP\Server;
use PHPUnit\Framework\TestCase;

class WelcomeTranslationTest extends TestCase {
    /** @dataProvider welcomeLanguages */
    public function testFirstLoginHeadingsUseTheAccountLanguage(string $language): void {
        $app = dirname(__DIR__, 3);
        $catalog = $language === 'en' ? [] : json_decode(file_get_contents("$app/l10n/$language.json"), true, 512, JSON_THROW_ON_ERROR)['translations'];
        $l = Server::get(IFactory::class)->get('gestion', $language);
        $_ = ['appVersion' => '4.0.0'];

        ob_start();
        try {
            require "$app/templates/content/changelog.php";
            $html = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $this->assertSame(($catalog['Welcome to GESTION'] ?? 'Welcome to GESTION') . ' 4.0.0', $document->getElementById('gestion-release-title')->textContent);
        foreach (['gestion-v4-title' => 'Billing in Gestion 4', 'gestion-first-login' => 'Getting started'] as $id => $english) {
            $this->assertSame($catalog[$english] ?? $english, $document->getElementById($id)->textContent);
        }
    }

    public static function welcomeLanguages(): array {
        return [['en'], ['fr'], ['es']];
    }
}
