<?php

declare(strict_types=1);

namespace OCA\Gestion\Tests\Unit\Service;

use OCA\Gestion\Service\TablePreferences;
use OCP\IConfig;
use PHPUnit\Framework\TestCase;

final class TablePreferencesTest extends TestCase {
    public function testStateIsScopedToTheUserCompanyAndProfile(): void {
        $stored = [];
        $config = $this->createMock(IConfig::class);
        $config->method('setUserValue')->willReturnCallback(static function ($user, $app, $key, $value) use (&$stored) {
            $stored[$user][$app][$key] = $value;
        });
        $config->method('getUserKeys')->willReturnCallback(static function ($user, $app) use (&$stored) {
            return array_keys($stored[$user][$app] ?? []);
        });
        $config->method('getUserValue')->willReturnCallback(static function ($user, $app, $key) use (&$stored) {
            return $stored[$user][$app][$key];
        });
        $owner = new TablePreferences($config, 'owner');
        $viewer = new TablePreferences($config, 'viewer');
        $state = ['order' => [[1, 'desc']], 'search' => 'été', 'length' => 100];
        $owner->save(1, 'global', 'client', $state);
        self::assertSame(['client' => $state], $owner->read(1, 'global', false));
        self::assertSame([], $viewer->read(1, 'global', false));
        self::assertSame([], $owner->read(2, 'global', false));
        self::assertSame([], $owner->read(1, 'canada', false));

        $bank = ['order' => [], 'month' => 'current', 'account' => 'fixture'];
        $owner->save(1, 'france', 'transactions', $bank);
        self::assertSame(['transactions' => $bank], $owner->read(1, 'france', true));
        self::assertSame([], $owner->read(1, 'france', false));
    }
}
