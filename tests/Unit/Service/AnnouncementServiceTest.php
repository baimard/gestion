<?php
namespace OCA\Gestion\Tests\Unit\Service;

use OCA\Gestion\Service\AnnouncementService;
use OCP\App\IAppManager;
use OCP\IConfig;
use PHPUnit\Framework\TestCase;

class AnnouncementServiceTest extends TestCase {
    private function service(IConfig $config, string $installed = AnnouncementService::VERSION, ?string $user = 'alice'): AnnouncementService {
        $apps = $this->createMock(IAppManager::class);
        $apps->method('getAppVersion')->with('gestion')->willReturn($installed);
        return new AnnouncementService($config, $apps, $user);
    }

    public function testSupportReminderIsOptionalAndScheduledPerAccount(): void {
        $values = [];
        $config = $this->createMock(IConfig::class);
        $config->method('getUserValue')->willReturnCallback(static function ($user, $app, $key, $default) use (&$values) {
            return $values[$user][$key] ?? $default;
        });
        $config->method('setUserValue')->willReturnCallback(static function ($user, $app, $key, $value) use (&$values): void {
            $values[$user][$key] = $value;
        });
        $alice = $this->service($config);
        $this->assertNull($alice->supportReminder(false));
        $this->assertSame([], $values);
        $alice->acknowledge(AnnouncementService::VERSION);
        $this->assertNull($alice->supportReminder(false));
        $this->assertEqualsWithDelta(time() + 7 * 86400, (int)$values['alice']['support_next'], 2);
        $this->assertFalse($alice->needsSupportCheck());

        foreach ([0, 1, 0] as $message) {
            $values['alice']['support_next'] = (string)(time() - 1);
            $this->assertSame($message, $alice->supportReminder(false));
            $this->assertEqualsWithDelta(time() + 90 * 86400, (int)$values['alice']['support_next'], 2);
            $this->assertNull($alice->supportReminder(false));
        }

        $alice->supportReminder(true);
        $values['alice']['support_next'] = '1';
        $this->assertFalse($this->service($config)->needsSupportCheck());
        $this->assertTrue($this->service($config, AnnouncementService::VERSION, 'bob')->needsSupportCheck());
        $this->assertFalse($this->service($config, AnnouncementService::VERSION, null)->needsSupportCheck());
    }

    public function testReadingTheAnnouncementDoesNotAcknowledgeIt(): void {
        $config = $this->createMock(IConfig::class);
        $config->method('getUserValue')->willReturn('');
        $config->expects($this->never())->method('setUserValue');
        $this->assertSame(AnnouncementService::VERSION, $this->service($config)->pendingVersion());
        $this->assertSame(AnnouncementService::VERSION, $this->service($config)->pendingVersion());
    }

    public function testEachUserAcknowledgesIndependentlyAcrossVersions(): void {
        $seen = [];
        $config = $this->createMock(IConfig::class);
        $config->method('getUserValue')->willReturnCallback(static function ($user) use (&$seen) { return $seen[$user] ?? ''; });
        $config->method('setUserValue')->willReturnCallback(static function ($user, $app, $key, $version) use (&$seen): void { $seen[$user] = $version; });
        $alice = $this->service($config);
        $alice->acknowledge(AnnouncementService::VERSION);
        $this->assertSame('', $alice->pendingVersion());
        $this->assertSame(AnnouncementService::VERSION, $this->service($config, AnnouncementService::VERSION, 'bob')->pendingVersion());
        $this->assertSame('', $this->service($config, '4.0.1')->pendingVersion());
    }

    public function testNoDisplayBeforeTheSelectedVersionOrWithoutLogin(): void {
        $config = $this->createMock(IConfig::class);
        $this->assertSame('', $this->service($config, '3.4.7')->pendingVersion());
        $this->assertSame('', $this->service($config, AnnouncementService::VERSION, null)->pendingVersion());
    }

    /** @dataProvider invalidAcknowledgements */
    public function testCannotAcknowledgeAnUnknownOrUnavailableVersion(string $installed, string $version, ?string $user): void {
        $config = $this->createMock(IConfig::class);
        $config->expects($this->never())->method('setUserValue');
        $this->expectException(\InvalidArgumentException::class);
        $this->service($config, $installed, $user)->acknowledge($version);
    }

    public function invalidAcknowledgements(): array {
        return [[AnnouncementService::VERSION, '4.0.1', 'alice'], ['3.4.7', AnnouncementService::VERSION, 'alice'], [AnnouncementService::VERSION, AnnouncementService::VERSION, null]];
    }

    public function testAnOldTabCannotDowngradeANewerAcknowledgement(): void {
        $config = $this->createMock(IConfig::class);
        $config->method('getUserValue')->willReturn('4.0.1');
        $config->expects($this->never())->method('setUserValue');
        $service = $this->service($config, '4.0.1');
        $this->assertSame('', $service->pendingVersion());
        $service->acknowledge(AnnouncementService::VERSION);
    }
}
