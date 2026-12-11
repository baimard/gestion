<?php

declare(strict_types=1);

namespace OCA\Gestion\Service;

use OCP\IDBConnection;

final class QontoPaymentLinks {
    private const TABLE = '*PREFIX*gestion_qonto_delivery';

    public function __construct(private IDBConnection $db, private DataService $data) {}

    public function forInvoice(array $config, int $company, int $invoice, ?string $url = null): array {
        $document = json_decode($this->data->getOneFacture($invoice), false, 512, JSON_THROW_ON_ERROR)[0] ?? null;
        if (($document->billing_mode ?? null) !== 'france' || empty($document->locked)) {
            throw new \DomainException('A finalized France invoice is required.');
        }

        $account = hash('sha256', $config['login']);
        $result = $this->db->executeQuery('SELECT account_hash, remote_id, payment_link_url FROM '
            . self::TABLE . ' WHERE company = ? AND invoice = ?', [$company, $invoice]);
        $record = $result->fetch();
        $result->closeCursor();
        if (!$record || $record['remote_id'] === null) return ['status' => 'requires_import'];
        if (!hash_equals($record['account_hash'], $account)) throw new \DomainException('Qonto organization changed.');

        if ($url === null) {
            $saved = $record['payment_link_url'];
            return ['status' => 'manual', 'url' => is_string($saved) && self::valid($saved) ? $saved : null];
        }

        $url = trim($url);
        if ($url !== '' && !self::valid($url)) throw new \InvalidArgumentException('Invalid Qonto payment URL.');
        $this->db->executeStatement('UPDATE ' . self::TABLE
            . ' SET payment_link_url = ? WHERE company = ? AND invoice = ? AND account_hash = ? AND remote_id = ?',
            [$url === '' ? null : $url, $company, $invoice, $account, $record['remote_id']]);
        return ['status' => 'manual', 'url' => $url === '' ? null : $url];
    }

    private static function valid(string $url): bool {
        if (strlen($url) > 1024 || filter_var($url, FILTER_VALIDATE_URL) === false) return false;
        $parts = parse_url($url);
        return ($parts['scheme'] ?? '') === 'https' && ($parts['host'] ?? '') === 'pay.qonto.com'
            && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['port'])
            && preg_match('~^/[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}/?$~Di', $parts['path'] ?? '') === 1;
    }
}
