<?php

declare(strict_types=1);

namespace OCA\Gestion\Service;

use OCP\IDBConnection;

final class QontoPaymentLinks {
    private const TABLE = '*PREFIX*gestion_qonto_delivery';

    public function __construct(private IDBConnection $db, private DataService $data,
        private FacturXService $facturX, private QontoApi $api) {}

    public function forInvoice(array $config, int $company, int $invoice, bool $create): array {
        $document = json_decode($this->data->getOneFacture($invoice), false, 512, JSON_THROW_ON_ERROR)[0] ?? null;
        if (($document->billing_mode ?? null) !== 'france' || empty($document->locked)) {
            throw new \DomainException('A finalized France invoice is required.');
        }

        $account = hash('sha256', $config['login']);
        $result = $this->db->executeQuery('SELECT account_hash, remote_id, payment_link_id, payment_link_pending FROM '
            . self::TABLE . ' WHERE company = ? AND invoice = ?', [$company, $invoice]);
        $record = $result->fetch();
        $result->closeCursor();
        if (!$record || $record['remote_id'] === null) {
            return ['status' => 'requires_import'];
        }
        if (!hash_equals($record['account_hash'], $account)) {
            throw new \DomainException('Qonto organization changed.');
        }

        $remote = QontoApi::id($record['remote_id']);
        $scope = [$company, $invoice, $account, $remote];
        $where = ' WHERE company = ? AND invoice = ? AND account_hash = ? AND remote_id = ?';
        if (!$create && !$record['payment_link_pending'] && $record['payment_link_id'] === null) return ['status' => 'available'];

        $number = StoredText::decode((string)$document->num);
        $row = $this->api->request($config, 'client_invoices/' . $remote)['client_invoice'] ?? [];
        if (($row['id'] ?? null) !== $remote || ($row['number'] ?? null) !== $number) {
            throw new \DomainException('Invoice access denied.');
        }
        $payable = ($row['status'] ?? null) === 'unpaid' && preg_match('/^0(?:\.0{1,2})?$/D', $row['amount_paid']['value'] ?? '');

        $companyData = json_decode($this->data->getConfiguration($document), false, 512, JSON_THROW_ON_ERROR)[0];
        $products = json_decode($this->data->getProduitsById($document->id_devis), false, 512, JSON_THROW_ON_ERROR);
        $currency = FacturXService::currency($companyData);
        $total = $this->facturX->calculateTotals($products)['totalTTC'];
        $amount = number_format($total, 2, '.', '');
        if ($total <= 0 || ($row['total_amount']['currency'] ?? null) !== $currency
            || ($row['total_amount_cents'] ?? null) !== (int)round($total * 100)) {
            return ['status' => 'invoice_data_mismatch'];
        }

        if ($record['payment_link_id'] !== null) {
            $id = QontoApi::id($record['payment_link_id']);
            $link = $this->api->request($config, 'payment_links/' . $id);
            if (($link['id'] ?? null) !== $id) throw new \RuntimeException('Invalid payment link.');
            return $this->validatedLink($link, $remote, $amount, $currency, (bool)$payable);
        }

        $existing = $this->findLink($config, $remote, $amount, $currency, (bool)$payable);
        if ($existing !== null) {
            $this->remember($where, $scope, $existing['id']);
            return $existing;
        }
        if ($record['payment_link_pending']) return ['status' => 'awaiting_confirmation'];

        if (!$payable) return ['status' => 'invoice_not_payable'];
        $debtor = trim(StoredText::decode((string)(($document->entreprise ?? '') ?: trim(($document->prenom ?? '') . ' ' . ($document->nom ?? '')))));
        if ($debtor === '') return ['status' => 'invoice_data_mismatch'];

        $connection = $this->api->request($config, 'payment_links/connections');
        if (($connection['status'] ?? null) !== 'enabled') return ['status' => 'provider_not_enabled'];
        $methods = $this->api->request($config, 'payment_links/payment_methods', ['amount' => $amount, 'currency' => $currency]);
        $enabled = [];
        foreach ($methods['payment_link_payment_methods'] ?? [] as $method) {
            if (($method['enabled'] ?? false) === true && in_array($method['name'] ?? null, ['credit_card', 'apple_pay', 'paypal', 'ideal'], true)) $enabled[] = $method['name'];
        }
        if (!$enabled) return ['status' => 'no_payment_methods'];

        $claimed = $this->db->executeStatement('UPDATE ' . self::TABLE . ' SET payment_link_pending = 1' . $where
            . ' AND payment_link_pending = 0 AND payment_link_id IS NULL', $scope);
        if ($claimed !== 1) return ['status' => 'awaiting_confirmation'];
        try {
            $response = $this->api->request($config, 'payment_links', [], ['json' => ['payment_link' => [
                'invoice_id' => $remote, 'invoice_number' => $number, 'debitor_name' => $debtor,
                'amount' => ['value' => $amount, 'currency' => $currency],
                'potential_payment_methods' => array_values(array_unique($enabled)),
            ]]]);
            $link = $this->validatedLink($response['payment_link'] ?? [], $remote, $amount, $currency, true);
            $this->remember($where, $scope, $link['id']);
            return $link;
        } catch (\RuntimeException $error) {
            if (in_array($error->getCode(), [400, 401, 403, 422, 429], true)) {
                $this->db->executeStatement('UPDATE ' . self::TABLE . ' SET payment_link_pending = 0' . $where
                    . ' AND payment_link_id IS NULL', $scope);
                throw $error;
            }
            return ['status' => 'awaiting_confirmation'];
        }
    }

    private function remember(string $where, array $scope, string $id): void {
        $this->db->executeStatement('UPDATE ' . self::TABLE . ' SET payment_link_id = ?, payment_link_pending = 0'
            . $where . ' AND payment_link_id IS NULL', [$id, ...$scope]);
    }

    private function findLink(array $config, string $remote, string $amount, string $currency, bool $payable): ?array {
        for ($page = 1; $page <= 100; $page++) {
            $data = $this->api->request($config, 'payment_links', ['page' => $page, 'per_page' => 100]);
            if (!is_array($data['payment_links'] ?? null) || !array_key_exists('next_page', $data['meta'] ?? [])) {
                throw new \RuntimeException('Invalid payment links list.');
            }
            foreach ($data['payment_links'] as $link) {
                if (($link['invoice_id'] ?? null) === $remote) return $this->validatedLink($link, $remote, $amount, $currency, $payable);
            }
            if ($data['meta']['next_page'] === null) return null;
            if ((int)$data['meta']['next_page'] !== $page + 1) break;
        }
        throw new \RuntimeException('Invalid payment links pagination.');
    }

    private function validatedLink(array $link, string $remote, string $amount, string $currency, bool $payable): array {
        $status = $link['status'] ?? '';
        if (($link['invoice_id'] ?? null) !== $remote || ($link['resource_type'] ?? null) !== 'Invoice'
            || !in_array($status, ['open', 'expired', 'canceled', 'paid', 'processing'], true)) {
            throw new \RuntimeException('Invalid payment link.');
        }
        $url = $link['url'] ?? '';
        if (!is_string($url) || !filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https'
            || parse_url($url, PHP_URL_HOST) !== 'pay.qonto.com' || parse_url($url, PHP_URL_USER) !== null
            || parse_url($url, PHP_URL_PORT) !== null) {
            throw new \RuntimeException('Invalid payment link URL.');
        }
        $value = $link['amount']['value'] ?? null;
        if (!is_string($value) || !preg_match('/^\d+(?:\.\d{1,2})?$/D', $value)
            || number_format((float)$value, 2, '.', '') !== $amount || ($link['amount']['currency'] ?? null) !== $currency) {
            throw new \RuntimeException('Invalid payment link amount.');
        }
        $id = QontoApi::id($link['id'] ?? null);
        if ($status === 'open' && !$payable) return ['id' => $id, 'status' => 'invoice_not_payable', 'url' => null];
        return ['id' => $id, 'status' => $status, 'url' => $status === 'open' ? $url : null];
    }
}
