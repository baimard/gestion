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
        if ($query) $url .= '?' . preg_replace('/%5B[0-9]+%5D=/', '%5B%5D=', http_build_query($query));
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
        $expectedStatus = $path === 'payment_links' && $post !== null ? 201 : 200;
        if ($status !== $expectedStatus) throw new \RuntimeException('Qonto HTTP ' . $status, $status);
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

    public static function accountScope(string $login, string $account): string {
        return hash('sha256', $login . ':' . self::id($account));
    }

    private function requireAccount(array $config, string $account): void {
        if (!in_array($account, array_column($this->accounts($config), 'id'), true)) throw new \DomainException('Bank account access denied.');
    }

    private function fileUrl(mixed $url): ?string {
        return is_string($url) && filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_SCHEME) === 'https'
            && !parse_url($url, PHP_URL_USER) ? $url : null;
    }

    public function statements(array $config, string $account, string $month, int $page): array {
        $this->requireAccount($config, $account);
        if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/D', $month, $parts)) throw new \InvalidArgumentException('Invalid month.');
        $period = $parts[2] . '-' . $parts[1];
        $data = $this->request($config, 'statements', ['bank_account_ids[]'=>$account, 'period_from'=>$period, 'period_to'=>$period, 'page'=>max(1,$page), 'per_page'=>25]);
        $items = [];
        foreach ($data['statements'] as $row) {
            if (($row['bank_account_id'] ?? null) !== $account) throw new \DomainException('Bank account access denied.');
            if (($row['period'] ?? '') !== $period) continue;
            $items[] = ['period'=>$period, 'name'=>$row['file']['file_name'] ?? '', 'url'=>$this->fileUrl($row['file']['file_url'] ?? null)];
        }
        return ['items'=>$items, 'next'=>$data['meta']['next_page'] ?? null];
    }

    public function transaction(array $config, string $account, string $id, bool $details = false): array {
        $this->requireAccount($config, $account);
        $row = $this->request($config, 'transactions/' . self::id($id), $details ? ['includes'=>['vat_details','attachments']] : [])['transaction'] ?? [];
        if (($row['bank_account_id'] ?? null) !== $account || ($row['id'] ?? null) !== $id) throw new \DomainException('Bank account access denied.');
        $files = [];
        foreach ($row['attachments'] ?? [] as $file) {
            $url = $this->fileUrl($file['url'] ?? null);
            if ($url !== null) $files[] = ['name'=>$file['file_name'] ?? '', 'url'=>$url];
        }
        return array_intersect_key($row, array_flip(['status', 'side', 'amount_cents', 'settled_at', 'reference', 'label']))
            + ['attachments'=>$files, 'currency'=>$row['currency'] ?? '', 'vat'=>array_map(
            static fn(array $item) => array_intersect_key($item, array_flip(['rate','amount','amount_excluding_vat'])), $row['vat_details']['items'] ?? [])];
    }

    public function transactions(array $config, string $account, string $from, string $to, int $page, string $status = 'completed'): array {
        $this->requireAccount($config, $account);
        $statuses = ['completed', 'pending', 'declined', 'reversed'];
        if ($status !== 'all' && !in_array($status, $statuses, true)) throw new \InvalidArgumentException('Invalid status.');
        $dateField = $status === 'completed' ? 'settled_at' : 'emitted_at';
        foreach ([$from, $to] as $date) {
            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$parsed || $parsed->format('Y-m-d') !== $date) throw new \InvalidArgumentException('Invalid date.');
        }
        if ($from > $to) throw new \InvalidArgumentException('Invalid date interval.');
        $data = $this->request($config, 'transactions', [
            'bank_account_id' => $account, 'status' => $status === 'all' ? $statuses : [$status],
            'sort_by' => $dateField . ':desc', $dateField . '_from' => $from . 'T00:00:00Z',
            $dateField . '_to' => $to . 'T23:59:59.999999Z', 'page' => max(1, $page), 'per_page' => 25,
        ]);
        $items = [];
        foreach ($data['transactions'] as $row) {
            if (($row['bank_account_id'] ?? null) !== $account) throw new \DomainException('Bank account access denied.');
            $items[] = array_intersect_key($row, array_flip(['id', 'emitted_at', 'settled_at', 'label', 'side', 'amount', 'currency', 'status']));
        }
        return ['items' => $items, 'next' => $data['meta']['next_page'] ?? null];
    }
}
