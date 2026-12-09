<?php
declare(strict_types=1);

namespace OCA\Gestion\Tests\Unit\Service;

use OCA\Gestion\Db\Bdd;
use OCA\Gestion\Service\CompanyService;
use OCP\Config\IUserConfig;
use OCP\{ISession, IUser, IUserManager};
use PHPUnit\Framework\TestCase;

final class CompanyShareTest extends TestCase {
    public function recipients(): array {
        return [
            'same account found twice' => [['account'], ['account'], 200],
            'primary address shared with another account' => [['account'], ['other'], 409],
            'different effective address' => [[], ['old-address'], 404],
        ];
    }

    /** @dataProvider recipients */
    public function testShareUsesOneUnambiguousEffectiveAddress(array $primary, array $system, int $status): void {
        $email = 'recipient@example.test';
        $db = $this->createMock(Bdd::class);
        $db->method('getCompaniesOwner')->with('owner')->willReturn([['id' => 3]]);
        $db->expects($status === 200 ? self::once() : self::never())->method('addShareUser')->with(3, 'account');
        $session = $this->createMock(ISession::class);
        $session->method('get')->with('CurrentCompany')->willReturn(3);
        $directory = $this->createMock(IUserManager::class);
        $directory->expects(self::never())->method('search');
        $directory->method('get')->willReturnCallback(function ($uid) use ($email) {
            $user = $this->createMock(IUser::class);
            $user->method('getUID')->willReturn($uid);
            $user->method('getEMailAddress')->willReturn($uid === 'old-address' ? 'current@example.test' : $email);
            return $user;
        });
        $addresses = $this->createMock(IUserConfig::class);
        $addresses->method('searchUsersByValueString')->willReturnCallback(static function ($app, $key, $value, $ignoreCase) use ($email, $primary, $system) {
            self::assertSame(['settings', $email, true], [$app, $value, $ignoreCase]);
            yield from $key === 'primary_email' ? $primary : $system;
        });
        $company = new CompanyService($db, 'owner', $session, $directory, $addresses);
        self::assertSame($status, $company->addShareUser(' Recipient@example.test ')->getStatus());
    }
}
