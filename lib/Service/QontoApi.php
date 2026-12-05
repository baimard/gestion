<?php
declare(strict_types=1);
namespace OCA\Gestion\Service;

use OCP\Http\Client\IClientService;

final class QontoApi {
    public function __construct(private IClientService $clients) {}

    public static function id(mixed $value): string {
        if (!is_string($value) || !preg_match('/^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/Di', $value)) {
            throw new \InvalidArgumentException('Invalid Qonto identifier.');
        }
        return $value;
    }

    public function request(array $config, string $path, array $query = [], ?array $post = null): array {
        $url = 'https://thirdparty.qonto.com/v2/' . $path;
        if ($query) $url .= '?' . http_build_query($query);
        $options = [
            'headers' => ['Authorization' => $config['login'] . ':' . $config['client_secret'], 'Accept' => 'application/json'],
            'allow_redirects' => false, 'http_errors' => false, 'timeout' => 30,
            'nextcloud' => ['allow_local_address' => false],
        ];
        try {
            $client = $this->clients->newClient();
            $response = $post === null ? $client->get($url, $options) : $client->post($url, $options + $post);
            $status = $response->getStatusCode();
            $body = (string)$response->getBody();
        } catch (\Throwable) {
            throw new \RuntimeException('Qonto request outcome unknown.');
        }
        if (str_ends_with($path, '/send_by_einvoice')) {
            if ($status === 204) return [];
            throw new \RuntimeException('Qonto HTTP ' . $status, $status);
        }
        if ($status !== 200) throw new \RuntimeException('Qonto HTTP ' . $status, $status);
        $data = json_decode($body, true);
        if (!is_array($data)) throw new \RuntimeException('Invalid Qonto response.');
        return $data;
    }

    public function suppliers(array $config, int $page): array {
        $data = $this->request($config, 'supplier_invoices', ['page' => max(1, $page), 'per_page' => 25]);
        $items = [];
        foreach ($data['supplier_invoices'] as $row) {
            $items[] = [
                'id' => self::id($row['id']), 'number' => $row['invoice_number'] ?? '', 'supplier' => $row['supplier_name'] ?? '',
                'status' => $row['status'] ?? '', 'network' => ($row['source_type'] ?? $row['source'] ?? '') === 'e_invoicing',
                'attachment' => !empty($row['display_attachment_id']) || !empty($row['attachment_id']),
            ];
        }
        return ['items' => $items, 'next' => $data['meta']['next_page'] ?? null];
    }

    public function attachment(array $config, string $invoice): array {
        $row = $this->request($config, 'supplier_invoices/' . self::id($invoice))['supplier_invoice'];
        if ($row['id'] !== $invoice) throw new \DomainException('Invoice access denied.');
        $id = self::id(($row['display_attachment_id'] ?? '') ?: $row['attachment_id']);
        $attachment = $this->request($config, 'attachments/' . $id)['attachment'];
        $url = $attachment['url'] ?? '';
        if ($attachment['id'] !== $id || !filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https') {
            throw new \DomainException('Attachment unavailable.');
        }
        return ['url' => $url];
    }

    public function accounts(array $config): array {
        if (($config['bank_read'] ?? false) !== true) throw new \DomainException('Bank access disabled.');
        $organization = $this->request($config, 'organization')['organization'];
        $items = [];
        foreach ($organization['bank_accounts'] as $row) {
            $items[] = ['id' => self::id($row['id']), 'name' => $row['name'] ?? $row['id']];
        }
        return $items;
    }

    public function transactions(array $config, string $account, string $from, string $to, int $page): array {
        if (!in_array($account, array_column($this->accounts($config), 'id'), true)) throw new \DomainException('Bank account access denied.');
        foreach ([$from, $to] as $date) {
            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$parsed || $parsed->format('Y-m-d') !== $date) throw new \InvalidArgumentException('Invalid date.');
        }
        if ($from > $to) throw new \InvalidArgumentException('Invalid date interval.');
        $data = $this->request($config, 'transactions', [
            'bank_account_id' => $account, 'settled_at_from' => $from . 'T00:00:00Z',
            'settled_at_to' => $to . 'T23:59:59.999999Z', 'page' => max(1, $page), 'per_page' => 25,
        ]);
        $items = [];
        foreach ($data['transactions'] as $row) {
            if (($row['bank_account_id'] ?? null) !== $account) throw new \DomainException('Bank account access denied.');
            $items[] = array_intersect_key($row, array_flip(['settled_at', 'label', 'side', 'amount', 'currency', 'status']));
        }
        return ['items' => $items, 'next' => $data['meta']['next_page'] ?? null];
    }
}
