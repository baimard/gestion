<?php
namespace OCA\Gestion\Tests\Unit\Service;

use OCA\Gestion\Service\PersonalMailService;
use OCP\App\IAppManager;
use OCP\Mail\Provider\IManager;
use OCP\Mail\Provider\IProvider;
use PHPUnit\Framework\TestCase;

class PersonalMailServiceTest extends TestCase {
    public function testEnabledMailWithoutAPersonalAccountIsUnavailable(): void {
        $apps = $this->createMock(IAppManager::class);
        $apps->method('isEnabledForUser')->with('mail')->willReturn(true);
        $provider = $this->createMock(IProvider::class);
        $provider->expects($this->once())->method('listServices')->with('alice')->willReturn([]);
        $manager = $this->createMock(IManager::class);
        $manager->method('findProviderById')->with('mail-application')->willReturn($provider);

        $this->assertSame(['available' => false], (new PersonalMailService($apps, $manager, 'alice'))->getStatus());
    }
}
