<?php
declare(strict_types=1);
namespace OCA\Gestion\Service;

use OCP\IDBConnection;

final class QontoDelivery {
    private const TABLE = '*PREFIX*gestion_qonto_delivery';
    public function __construct(private IDBConnection $db, private QontoApi $api, private PdfService $pdf, private DataService $data) {}

    public function process(array $config, int $company, int $invoice, bool $send): array {
        $document = json_decode($this->data->getOneFacture($invoice))[0] ?? null;
        if (($document->billing_mode ?? null) !== 'france' || empty($document->locked)) {
            throw new \DomainException('A finalized France invoice is required.');
        }
        $key = [$company, $invoice];
        $record = $this->db->executeQuery('SELECT * FROM ' . self::TABLE . ' WHERE company = ? AND invoice = ?', $key)->fetch();
        $account = hash('sha256', $config['login']);
        if ($record && $record['account_hash'] !== $account) throw new \DomainException('Qonto organization changed.');
        if (!$record && !$send) return ['status' => 'Not imported'];
        if ($send && (!$record || !$record['accepted'])) {
            $settings = $this->api->request($config, 'einvoicing/settings');
            if (($settings['sending_status'] ?? '') !== 'enabled') throw new \DomainException('Qonto e-invoicing is disabled.');
        }

        if (!$record) {
            $pdf = $this->pdf->buildFacturX($invoice, true);
            if (!is_string($pdf) || strlen($pdf) > 5000000) throw new \RuntimeException('Cannot import this Factur-X PDF.');
            $marker = bin2hex(random_bytes(16));
            $filename = $marker . '.pdf';
            // Commit the unique reservation before the non-idempotent network operation.
            $this->db->executeStatement('INSERT INTO ' . self::TABLE . ' (company,invoice,account_hash,marker) VALUES (?,?,?,?)', [...$key, $account, $marker]);
            try {
                $result = $this->api->request($config, 'client_invoices/bulk', [], ['multipart' => [
                    ['name' => 'client_invoices', 'contents' => $pdf, 'filename' => $filename, 'headers' => ['Content-Type' => 'application/pdf']],
                    ['name' => 'import_clients', 'contents' => 'true'],
                ]]);
            } catch (\RuntimeException $e) {
                // Only release on an explicit rejection of the entire batch.
                if (in_array($e->getCode(), [400,401,403,422,429], true)) {
                    $this->db->executeStatement('DELETE FROM ' . self::TABLE . ' WHERE company = ? AND invoice = ? AND marker = ? AND remote_id IS NULL', [...$key, $marker]);
                }
                throw $e;
            }
            $import = $result['client_invoices'][0] ?? [];
            if (($import['file_name'] ?? null) !== $filename) throw new \RuntimeException('Qonto import needs reconciliation.');
            $remote = QontoApi::id($import['invoice_id'] ?? null);
        } else {
            $remote = $record['remote_id'] ?? $this->reconcile($config, $record['marker'], (string)$document->num);
            if ($remote === null) return ['status' => 'Import awaiting reconciliation'];
        }
        if (empty($record['remote_id'])) {
            $this->db->executeStatement('UPDATE ' . self::TABLE . ' SET remote_id = ? WHERE company = ? AND invoice = ?', [$remote, ...$key]);
        }
        $path = 'client_invoices/' . QontoApi::id($remote);
        $read = function () use ($config, $path, $remote, $document) {
            $row = $this->api->request($config, $path)['client_invoice'] ?? [];
            if (($row['id'] ?? '') !== $remote || ($row['number'] ?? '') !== (string)$document->num) {
                throw new \RuntimeException('Invalid Qonto invoice.');
            }
            return $row;
        };
        $row = $read();
        $accepted = !empty($record['accepted']);
        $status = self::status($row, $accepted);
        if ($send && $status === 'Imported') {
            if (empty($row['client']['id'])) return ['id' => $remote, 'status' => 'Awaiting Qonto client'];
            $client = $this->api->request($config, 'clients/' . QontoApi::id($row['client']['id']))['client'] ?? [];
            if (($client['id'] ?? '') !== $row['client']['id'] || ($client['e_invoicing_reachable'] ?? false) !== true) {
                throw new \DomainException('Recipient unreachable for e-invoicing.');
            }
            $this->api->request($config, $path . '/send_by_einvoice', [], []);
            $this->db->executeStatement('UPDATE ' . self::TABLE . ' SET accepted = 1 WHERE company = ? AND invoice = ?', $key);
            $status = self::status($read(), true);
        }
        return ['id' => $remote, 'status' => $status];
    }

    private function reconcile(array $config, string $marker, string $number): ?string {
        $page = 1;
        do {
            $data = $this->api->request($config, 'client_invoices', ['exclude_imported' => 'false', 'page' => $page, 'per_page' => 100]);
            foreach ($data['client_invoices'] as $row) {
                if (($row['number'] ?? null) !== $number || empty($row['attachment_id'])) continue;
                $attachment = $this->api->request($config, 'attachments/' . QontoApi::id($row['attachment_id']))['attachment'];
                if (($attachment['id'] ?? '') === $row['attachment_id'] && ($attachment['file_name'] ?? '') === $marker . '.pdf') {
                    return QontoApi::id($row['id']);
                }
            }
            $next = $data['meta']['next_page'] ?? null;
            if ($next !== null && (int)$next !== $page + 1) throw new \RuntimeException('Invalid Qonto pagination.');
            $page++;
        } while ($next !== null);
        return null;
    }

    public static function status(array $row, bool $accepted): string {
        $codes = array_map('intval', array_column($row['einvoicing_lifecycle_events'] ?? [], 'status_code'));
        if (array_intersect($codes, [210, 213])) return 'Rejected';
        if (array_intersect($codes, range(201, 209))) return 'Transmitted';
        if ($accepted || in_array(200, $codes, true)) return 'Accepted for processing';
        return 'Imported';
    }
}
