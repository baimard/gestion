<?php
declare(strict_types=1);

namespace OCA\Gestion\Tests\Integration;

use OCP\App\IAppManager;
use OCP\Server;
use PHPUnit\Framework\TestCase;

final class AppTest extends TestCase {
    public function testGestionIsInstalled(): void {
        self::assertTrue(Server::get(IAppManager::class)->isInstalled('gestion'));
    }
}
