<?php
namespace OCA\Gestion\Service;

use OCP\App\IAppManager;
use OCP\IConfig;

class AnnouncementService {
    // Change this version only when a new announcement must be shown to everyone.
    public const VERSION = '4.0.0-alpha.20261204.3';
    private const SEEN_KEY = 'announcement_seen';

    public function __construct(private IConfig $config, private IAppManager $appManager, private $UserId) {
    }

    public function needsSupportCheck(): bool {
        return $this->UserId
            && $this->config->getUserValue($this->UserId, 'gestion', 'support_disabled', '') !== '1'
            && (int)$this->config->getUserValue($this->UserId, 'gestion', 'support_next', '0') <= time();
    }

    // Only a CSRF-protected POST can start or advance the reminder schedule.
    public function supportReminder(bool $disable): ?int {
        if (!$this->UserId) return null;
        if ($disable) {
            $this->config->setUserValue($this->UserId, 'gestion', 'support_disabled', '1');
            return null;
        }
        if (!$this->needsSupportCheck() || $this->pendingVersion() !== '') return null;

        $next = $this->config->getUserValue($this->UserId, 'gestion', 'support_next', '0');
        $firstVisit = $next === '0';
        $deadline = time() + ($firstVisit ? 7 : 90) * 86400;
        $this->config->setUserValue($this->UserId, 'gestion', 'support_next', (string)$deadline);
        if ($firstVisit) return null;

        $index = (int)$this->config->getUserValue($this->UserId, 'gestion', 'support_message', '0');
        $this->config->setUserValue($this->UserId, 'gestion', 'support_message', (string)(1 - $index));
        return $index;
    }

    public function pendingVersion(): string {
        if (!$this->UserId || version_compare($this->appManager->getAppVersion('gestion'), self::VERSION, '<')) {
            return '';
        }
        $seen = $this->config->getUserValue($this->UserId, 'gestion', self::SEEN_KEY, '');
        return $seen !== '' && version_compare($seen, self::VERSION, '>=') ? '' : self::VERSION;
    }

    public function acknowledge(string $version): void {
        if (!$this->UserId || $version !== self::VERSION || version_compare($this->appManager->getAppVersion('gestion'), self::VERSION, '<')) {
            throw new \InvalidArgumentException('Invalid announcement version.');
        }
        $seen = $this->config->getUserValue($this->UserId, 'gestion', self::SEEN_KEY, '');
        if ($seen === '' || version_compare($seen, $version, '<')) {
            $this->config->setUserValue($this->UserId, 'gestion', self::SEEN_KEY, $version);
        }
    }
}
