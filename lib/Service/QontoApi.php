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
        if ($status !== 200) throw new \RuntimeException('Qonto HTTP ' . $status, $status);
        $data = json_decode($body, true);
        if (!is_array($data)) throw new \RuntimeException('Invalid Qonto response.');
        return $data;
    }

    public function suppliers(array $config, int $page): array {
        return $this->invoicePage($config, 'supplier_invoices', $page, 25);
    }

    public function issued(array $config, int $page): array {
        return $this->invoicePage($config, 'client_invoices', $page, 25);
    }

    /** The two list endpoints have no common issue-date range filter. Read every page,
     * including late imports, without keeping the entire history in memory. */
    public function monthlyInvoices(array $config, string $month, bool $received): \Generator {
        $resource = $received ? 'supplier_invoices' : 'client_invoices';
        $page = 1;
        $seen = [];
        $count = null;
        do {
            $data = $this->invoicePage($config, $resource, $page, 100);
            $count ??= $data['count'];
            foreach ($data['items'] as $item) {
                // A shifting result set can repeat an invoice while omitting another.
                if (isset($seen[$item['id']])) throw new \RuntimeException('Inconsistent Qonto invoice pages.');
                $seen[$item['id']] = true;
                if ($item['date'] === null || str_starts_with($item['date'], $month . '-')) yield $item;
            }
            $page = $data['next'];
        } while ($page !== null);
        if ($count !== null && count($seen) !== $count) throw new \RuntimeException('Incomplete Qonto invoice list.');
    }

    private function invoicePage(array $config, string $resource, int $page, int $size): array {
        $received = $resource === 'supplier_invoices';
        $query = ['page' => max(1, $page), 'per_page' => $size];
        if (!$received) {
            $query['exclude_imported'] = 'false';
            $query['filter']['status'] = 'unpaid,paid,canceled';
        }
        $data = $this->request($config, $resource, $query);
        $next = $data['meta']['next_page'] ?? null;
        if (!is_array($data[$resource] ?? null)
            || (count($data[$resource]) >= $size && !array_key_exists('next_page', $data['meta'] ?? [])
                && !isset($data['meta']['total_pages']) && !isset($data['meta']['total_count']))
            || ($data['meta']['current_page'] ?? $query['page']) !== $query['page']
            || ($next !== null && ($next !== $query['page'] + 1 || !$data[$resource]))
            || ($next === null && ($data['meta']['total_pages'] ?? 0) > $query['page'])) {
            throw new \RuntimeException('Invalid Qonto invoice page.');
        }
        $items = [];
        foreach ($data[$resource] as $row) {
            if (!$received && ($row['status'] ?? '') === 'draft') continue;
            $credit = $received && (!empty($row['is_credit_note']) || ($row['attachment_category'] ?? '') === 'CREDIT_NOTE');
            $amount = $row['total_amount'] ?? [];
            $cents = !$received && is_int($row['total_amount_cents'] ?? null)
                ? $row['total_amount_cents'] : self::amountCents($amount['value'] ?? null);
            $currency = $amount['currency'] ?? $row['currency'] ?? '';
            $date = $row['issue_date'] ?? '';
            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            $item = [
                'id' => self::id($row['id']),
                'date' => $parsed && $parsed->format('Y-m-d') === $date ? $date : null,
                'status' => $row['status'] ?? '',
                'amountCents' => $credit && $cents !== null ? -abs($cents) : $cents,
                'currency' => preg_match('/^[A-Z]{3}$/D', $currency) ? $currency : '',
            ];
            if ($received) {
                $source = $row['source_type'] ?? $row['source'] ?? '';
                // An unlinked Qonto supplier has a nil UUID shared by every unlinked supplier.
                $supplierId = $row['supplier_id'] ?? null;
                $items[] = $item + [
                    'number' => $row['invoice_number'] ?? '',
                    'supplier' => $row['supplier_name'] ?? $row['issuer_name'] ?? '',
                    'supplierId' => $supplierId === '00000000-0000-0000-0000-000000000000' ? null : $supplierId,
                    'network' => $source === 'e_invoicing',
                    'creditNote' => $credit,
                    'attachment' => !empty($row['display_attachment_id']) || !empty($row['attachment_id']),
                    'excluded' => !empty($row['is_attachment_non_financial'])
                        || (!$credit && ($row['is_attachment_invoice'] ?? null) === false)
                        || !in_array($row['attachment_category'] ?? 'INVOICE', ['INVOICE', 'CREDIT_NOTE'], true)
                        || in_array($item['status'], ['discarded', 'rejected'], true)
                        || QontoDelivery::status($row, false) === 'Rejected',
                    'duplicate' => !empty($row['has_duplicates']),
                    'knownSource' => $source !== '',
                ];
            } else {
                $client = $row['client'] ?? [];
                $delivery = QontoDelivery::status($row, false);
                $items[] = $item + [
                    'number' => $row['number'] ?? '',
                    'customer' => ($client['name'] ?? '') ?: trim(($client['first_name'] ?? '') . ' ' . ($client['last_name'] ?? '')),
                    'delivery' => $delivery === 'Imported' ? '' : $delivery,
                ];
            }
        }
        return ['items' => $items, 'next' => $next, 'count' => $data['meta']['total_count'] ?? null];
    }

    private static function amountCents(mixed $value): ?int {
        if (!is_string($value) || !preg_match('/^(-?)([0-9]{1,13})(?:\.([0-9]{1,2})0*)?$/D', $value, $parts)) return null;
        return ($parts[1] === '-' ? -1 : 1) * ((int)$parts[2] * 100 + (int)str_pad($parts[3] ?? '', 2, '0'));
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
