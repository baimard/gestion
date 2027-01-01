<?php
namespace OCA\Gestion\Tests\Unit\Service;

use OCA\Gestion\Db\Bdd;
use OCA\Gestion\Service\{BankMatchSuggestions, DataService, ElectronicInvoiceProviderService, FacturXService, InvoiceComparison, PdfService, QontoApi, QontoDelivery, QontoPaymentLinks};
use OCP\DB\IResult;
use OCP\Http\Client\{IClient, IClientService, IResponse};
use OCP\{IDBConnection, ISession};
use OCP\Security\ICrypto;
use PHPUnit\Framework\TestCase;

class QontoTest extends TestCase {
    private const CONFIG = ['login' => 'test-org', 'client_secret' => 'mock-key'];
    private const ID = '00000000-0000-4000-8000-000000000001';
    private const OTHER = '00000000-0000-4000-8000-000000000002';

    private function api(callable $handle): QontoApi {
        $client = $this->createMock(IClient::class);
        foreach (['get','post'] as $method) {
            $client->method($method)->willReturnCallback(function ($url, $options) use ($handle, $method) {
                self::assertFalse($options['allow_redirects']);
                self::assertSame('test-org:mock-key', $options['headers']['Authorization']);
                [$status, $data] = $handle($method, substr($url, strlen('https://thirdparty.qonto.com/v2/')), $options);
                $r = $this->createMock(IResponse::class);
                $r->method('getStatusCode')->willReturn($status);
                $r->method('getBody')->willReturn(json_encode($data));
                return $r;
            });
        }
        $factory = $this->createMock(IClientService::class);
        $factory->method('newClient')->willReturn($client);
        return new QontoApi($factory);
    }

    private function database(): IDBConnection {
        $pdo = new \PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE gestion_qonto_delivery(company INTEGER, invoice INTEGER, account_hash TEXT, marker TEXT, remote_id TEXT, accepted INTEGER DEFAULT 0, payment_link_url TEXT, PRIMARY KEY(company,invoice))');
        $exec = function ($sql, $params) use ($pdo) {
            $s = $pdo->prepare(str_replace('*PREFIX*', '', $sql));
            $s->execute($params);
            return $s;
        };
        $db = $this->createMock(IDBConnection::class);
        $db->method('executeQuery')->willReturnCallback(function ($sql, $params) use ($exec) {
            $r = $this->createMock(IResult::class);
            $r->method('fetch')->willReturn($exec($sql, $params)->fetch(\PDO::FETCH_ASSOC));
            return $r;
        });
        $db->method('executeStatement')->willReturnCallback(fn($sql, $params) => $exec($sql, $params)->rowCount());
        return $db;
    }

    public function testPaymentLinkCanBeStoredAndCopiedOnlyForTrackedCompanyAndOrganization(): void {
        $db = $this->database();
        $db->executeStatement('INSERT INTO *PREFIX*gestion_qonto_delivery (company,invoice,remote_id,account_hash,marker) VALUES (?,?,?,?,?)',
            [2, 4, self::ID, hash('sha256', self::CONFIG['login']), 'fixture']);
        $data = $this->createMock(DataService::class);
        $data->method('getOneFacture')->willReturn('[{"locked":1,"billing_mode":"france"}]');
        $service = new QontoPaymentLinks($db, $data);
        $url = 'https://pay.qonto.com/' . self::OTHER;
        self::assertSame('requires_import', $service->forInvoice(self::CONFIG, 3, 4, $url)['status']);
        self::assertNull($service->forInvoice(self::CONFIG, 2, 4)['url']);
        self::assertSame($url, $service->forInvoice(self::CONFIG, 2, 4, $url)['url']);
        self::assertSame($url, $service->forInvoice(self::CONFIG, 2, 4)['url']);
        foreach (['https://example.test/' . self::OTHER, 'https://pay.qonto.com@elsewhere.test/' . self::OTHER,
            'https://pay.qonto.com/invoices/' . self::OTHER] as $invalid) {
            try {
                $service->forInvoice(self::CONFIG, 2, 4, $invalid);
                self::fail('A URL outside the Qonto payment-link format was accepted.');
            } catch (\InvalidArgumentException $expected) {
                self::assertSame($url, $service->forInvoice(self::CONFIG, 2, 4)['url']);
            }
        }
        self::assertNull($service->forInvoice(self::CONFIG, 2, 4, '')['url']);
        $this->expectException(\DomainException::class);
        $service->forInvoice(array_replace(self::CONFIG, ['login' => 'different-account']), 2, 4);
    }

    public function testSuggestionRequiresSettledCreditAndExactAmountAndCurrency(): void {
        $db = $this->createMock(Bdd::class);
        $row = ['id' => 1, 'num' => 'F-10', 'id_devis' => 2, 'entreprise' => 'Test', 'prenom' => '', 'nom' => ''];
        $db->expects(self::once())->method('bankMatchCandidates')->with(2, '2026-08-03', '2026-12-01')
            ->willReturn([$row, array_replace($row, ['id' => 3, 'num' => 'F-1']),
                array_replace($row, ['id' => 4, 'id_devis' => 4]),
                array_replace($row, ['id' => 5, 'issuer_snapshot' => '{"devise":"USD"}'])]);
        $db->method('getListProduit')->willReturnCallback(static fn(int $quote) => json_encode([
            ['quantite' => 1, 'prix_unitaire' => $quote === 4 ? 101 : 100, 'vat' => 20],
        ]));
        $data = $this->createMock(DataService::class);
        $data->method('getConfiguration')->willReturn('[{"devise":"EUR"}]');
        $service = new BankMatchSuggestions($db, $data, new FacturXService());
        $credit = ['status' => 'completed', 'side' => 'credit', 'amount_cents' => 12000, 'currency' => 'EUR',
            'settled_at' => '2026-12-01T10:00:00Z', 'reference' => 'Paiement F-1'];
        self::assertSame([], $service->forCredit(2, array_replace($credit, ['status' => 'pending'])));
        self::assertSame([], $service->forCredit(2, array_replace($credit, ['side' => 'debit'])));
        $matches = $service->forCredit(2, $credit);
        self::assertSame([3, 1], array_column($matches, 'id'));
        self::assertSame([true, false], array_column($matches, 'reference'));
    }

    public static function importOutcomes(): array {
        $cases = [['success'], ['lost response']];
        foreach ([401, 403, 429] as $status) {
            $cases["import rejects with $status"] = ['import refused', $status];
            $cases["send rejects with $status"] = ['send refused', $status];
        }
        return $cases;
    }

    /** @dataProvider importOutcomes */
    public function testExplicitImportSendAndRefresh(string $outcome, int $refusal = 0): void {
        $filename = null;
        $imports = $sends = 0;
        $events = [];
        $api = $this->api(function ($method, $path, $options) use ($outcome, $refusal, &$filename, &$imports, &$sends, &$events) {
            if ($path === 'einvoicing/settings') return [200, ['sending_status'=>'enabled']];
            if ($path === 'client_invoices/bulk') {
                $imports++;
                if ($outcome === 'import refused' && $imports === 1) return [$refusal, []];
                $file = $options['multipart'][0];
                self::assertSame('client_invoices', $file['name']);
                self::assertSame('native-pdf', $file['contents']);
                $filename = $file['filename'];
                if ($outcome === 'lost response') throw new \RuntimeException('timeout');
                return [200, ['client_invoices'=>[['file_name'=>$filename, 'invoice_id'=>self::ID]]]];
            }
            if (str_starts_with($path, 'client_invoices?')) {
                self::assertStringContainsString('exclude_imported=false', $path);
                if ($filename === null) return [200, ['client_invoices' => []]];
                return [200, ['client_invoices'=>[['number'=>'F01', 'id'=>self::ID, 'attachment_id'=>self::OTHER]]]];
            }
            if ($path === 'attachments/' . self::OTHER) return [200, ['attachment'=>['id'=>self::OTHER,'file_name'=>$filename]]];
            if ($path === 'client_invoices/' . self::ID) return [200, ['client_invoice'=>['id'=>self::ID, 'number'=>'F01', 'client'=>['id'=>self::OTHER], 'einvoicing_lifecycle_events'=>$events]]];
            if ($path === 'clients/' . self::OTHER) return [200, ['client'=>['id'=>self::OTHER, 'e_invoicing_reachable'=>true]]];
            self::assertSame('client_invoices/' . self::ID . '/send_by_einvoice', $path);
            $sends++;
            if ($outcome === 'send refused' && $sends === 1) return [$refusal, []];
            return [204, null];
        });
        $pdf = $this->createMock(PdfService::class);
        $expectedImports = $outcome === 'import refused' ? 2 : 1;
        $pdf->expects(self::exactly($expectedImports))->method('buildFacturX')->with(4,true)->willReturn('native-pdf');
        $data = $this->createMock(DataService::class);
        $data->method('getOneFacture')->willReturn('[{"locked":1,"billing_mode":"france","num":"F01"}]');
        $delivery = new QontoDelivery($this->database(), $api, $pdf, $data);
        if ($refusal !== 0) {
            try {
                $delivery->process(self::CONFIG, 2, 4, true);
                self::fail('Expected Qonto to refuse the first attempt.');
            } catch (\RuntimeException $e) {
                self::assertSame($refusal, $e->getCode());
            }
            $status = $delivery->process(self::CONFIG, 2, 4, false)['status'];
            self::assertSame($outcome === 'import refused' ? 'Not imported' : 'Imported', $status);
            self::assertSame(1, $imports);
            self::assertSame($outcome === 'send refused' ? 1 : 0, $sends);
        }
        if ($outcome === 'lost response') {
            try {
                $delivery->process(self::CONFIG, 2, 4, true);
                self::fail('Expected transport failure.');
            } catch (\RuntimeException $e) { self::assertSame('Qonto request outcome unknown.', $e->getMessage()); }
            self::assertSame('Imported', $delivery->process(self::CONFIG, 2, 4, false)['status']);
            self::assertSame(0, $sends);
        }
        self::assertSame('Accepted for processing', $delivery->process(self::CONFIG, 2, 4, true)['status']);
        $events = [['status_code'=>201]];
        self::assertSame('Transmitted', $delivery->process(self::CONFIG, 2, 4, true)['status']);
        $events[] = ['status_code'=>213, 'timestamp'=>'2026-03-01T10:01:00Z', 'reason'=>'Duplicate', 'reason_message'=>'Already received'];
        $response = $delivery->process(self::CONFIG, 2, 4, false);
        self::assertSame('Rejected', $response['status']);
        self::assertSame($events, $response['events']);
        self::assertSame($expectedImports, $imports);
        self::assertSame($outcome === 'send refused' ? 2 : 1, $sends);
    }

    public function testExistingNumberOnLaterPagePreventsNewImport(): void {
        $api = $this->api(function ($method, $path) {
            self::assertSame('get', $method);
            if ($path === 'einvoicing/settings') return [200, ['sending_status'=>'enabled']];
            self::assertStringStartsWith('client_invoices?', $path);
            parse_str(parse_url($path, PHP_URL_QUERY), $params);
            if ($params['page'] === '1') return [200, ['client_invoices'=>[], 'meta'=>['next_page'=>2]]];
            self::assertSame('2', $params['page']);
            return [200, ['client_invoices'=>[['number'=>'F01','id'=>self::ID]]]];
        });
        $data = $this->createMock(DataService::class);
        $data->method('getOneFacture')->willReturn('[{"locked":1,"billing_mode":"france","num":"F01"}]');
        $pdf = $this->createMock(PdfService::class);
        $pdf->expects(self::never())->method('buildFacturX');
        $delivery = new QontoDelivery($this->database(), $api, $pdf, $data);
        self::assertSame('Invoice number already exists in Qonto. Verify it there.', $delivery->process(self::CONFIG,2,4,true)['status']);
    }

    public function testUncertainSendIsNotRepeatedAndCanBeReconciled(): void {
        $db = $this->database();
        $db->executeStatement('INSERT INTO *PREFIX*gestion_qonto_delivery (company,invoice,remote_id,account_hash,marker) VALUES (?,?,?,?,?)',
            [2, 4, self::ID, hash('sha256', self::CONFIG['login']), 'fixture']);
        $sends = 0;
        $events = [];
        $api = $this->api(function ($method, $path) use (&$sends, &$events, &$delivery) {
            if ($path === 'einvoicing/settings') return [200, ['sending_status'=>'enabled']];
            if ($path === 'client_invoices/' . self::ID) return [200, ['client_invoice'=>['id'=>self::ID,'number'=>'F01','client'=>['id'=>self::OTHER],'einvoicing_lifecycle_events'=>$events]]];
            if ($path === 'clients/' . self::OTHER) return [200,['client'=>['id'=>self::OTHER,'e_invoicing_reachable'=>true]]];
            self::assertSame('client_invoices/' . self::ID . '/send_by_einvoice', $path);
            ++$sends;
            self::assertSame('Transmission awaiting confirmation', $delivery->process(self::CONFIG,2,4,true)['status']);
            throw new \RuntimeException('timeout');
        });
        $data = $this->createMock(DataService::class);
        $data->method('getOneFacture')->willReturn('[{"locked":1,"billing_mode":"france","num":"F01"}]');
        $delivery = new QontoDelivery($db,$api,$this->createMock(PdfService::class),$data);
        self::assertSame('Transmission awaiting confirmation', $delivery->process(self::CONFIG,2,4,true)['status']);
        self::assertSame('Transmission awaiting confirmation', $delivery->process(self::CONFIG,2,4,true)['status']);
        $events[] = ['status_code'=>201];
        self::assertSame('Transmitted', $delivery->process(self::CONFIG,2,4,false)['status']);
        self::assertSame(1,$sends);
    }

    public function testErrorsAreRedacted(): void {
        foreach ([401,403,429] as $status) {
            $api = $this->api(fn() => [$status, ['detail'=>'sensitive-fixture']]);
            try {
                $api->suppliers(self::CONFIG, 1);
                self::fail('Expected rejection.');
            } catch (\RuntimeException $e) {
                self::assertSame('Qonto HTTP ' . $status, $e->getMessage());
                self::assertSame($status, $e->getCode());
            }
        }
    }

    public function testBankDisabledAndAccountIsolation(): void {
        $calls = 0;
        $api = $this->api(function () use (&$calls) {
            $calls++;
            return [200, ['organization'=>['bank_accounts'=>[['id'=>self::ID]]]]];
        });
        foreach ([false,true] as $enabled) {
            try {
                $api->transactions(self::CONFIG + ['bank_read'=>$enabled], self::OTHER, '2026-12-01', '2026-12-05', 1);
                self::fail('Expected bank access denial.');
            } catch (\DomainException $e) {
                self::assertSame($enabled ? 'Bank account access denied.' : 'Bank access disabled.', $e->getMessage());
            }
        }
        self::assertSame(1, $calls);
    }

    public function testDifferentAccountInTransactionResponseIsRejected(): void {
        $api = $this->api(function ($method, $path) {
            if ($path === 'organization') return [200, ['organization'=>['bank_accounts'=>[['id'=>self::ID]]]]];
            parse_str(parse_url($path, PHP_URL_QUERY), $query);
            self::assertSame(self::ID, $query['bank_account_id']);
            self::assertSame('2', $query['page']);
            self::assertSame('2026-12-01T00:00:00Z', $query['settled_at_from']);
            return [200, ['transactions'=>[['bank_account_id'=>self::OTHER]]]];
        });
        $this->expectException(\DomainException::class);
        $api->transactions(self::CONFIG + ['bank_read'=>true], self::ID, '2026-12-01', '2026-12-05', 2);
    }

    public function testAllTransactionsUseEveryStatusAndOneDateRange(): void {
        $api = $this->api(function ($method, $path) {
            if ($path === 'organization') return [200, ['organization' => ['bank_accounts' => [['id' => self::ID]]]]];
            parse_str(parse_url($path, PHP_URL_QUERY), $query);
            self::assertSame(['completed', 'pending', 'declined', 'reversed'], $query['status']);
            self::assertSame(self::ID, $query['bank_account_id']);
            self::assertSame('2024-02-01T00:00:00Z', $query['emitted_at_from']);
            self::assertSame('2024-02-29T23:59:59.999999Z', $query['emitted_at_to']);
            self::assertSame('emitted_at:desc', $query['sort_by']);
            self::assertSame('2', $query['page']);
            return [200, ['transactions' => [
                ['bank_account_id' => self::ID, 'status' => 'pending'],
                ['bank_account_id' => self::ID, 'status' => 'completed'],
            ], 'meta' => ['next_page' => 3]]];
        });
        $result = $api->transactions(self::CONFIG + ['bank_read' => true], self::ID, '2024-02-01', '2024-02-29', 2, 'all');
        self::assertSame(['pending', 'completed'], array_column($result['items'], 'status'));
        self::assertSame(3, $result['next']);
    }

    public function testBankDetailAndStatementsUseOnlyScopedReads(): void {
        $api = $this->api(function ($method, $path) {
            self::assertSame('get', $method);
            if ($path === 'organization') return [200, ['organization'=>['bank_accounts'=>[['id'=>self::ID]]]]];
            parse_str(parse_url($path, PHP_URL_QUERY), $query);
            if (str_starts_with($path, 'statements?')) {
                self::assertSame([self::ID], $query['bank_account_ids']);
                self::assertSame('02-2024', $query['period_from']);
                self::assertSame($query['period_from'], $query['period_to']);
                return [200, ['statements'=>[['bank_account_id'=>self::ID, 'period'=>'02-2024','file'=>['file_name'=>'month.pdf','file_url'=>'https://example.test/month']]], 'meta'=>['next_page'=>2]]];
            }
            if (str_starts_with($path, 'transactions?')) {
                self::assertSame(['pending'], $query['status']);
                self::assertArrayHasKey('emitted_at_from', $query);
                return [200, ['transactions'=>[]]];
            }
            self::assertSame(['vat_details','attachments'], $query['includes']);
            return [200, ['transaction'=>['id'=>self::OTHER,'bank_account_id'=>self::ID,'currency'=>'EUR',
                'attachments'=>[['file_name'=>'receipt.pdf','url'=>'https://example.test/file'],['url'=>'http://example.test/invalid']],
                'vat_details'=>['items'=>[['rate'=>20,'amount'=>2,'amount_excluding_vat'=>10]]]]]];
        });
        $c = self::CONFIG + ['bank_read'=>true];
        $detail = $api->transaction($c,self::ID,self::OTHER,true);
        self::assertSame([['name'=>'receipt.pdf','url'=>'https://example.test/file']], $detail['attachments']);
        self::assertSame(2,$detail['vat'][0]['amount']);
        self::assertSame(2,$api->statements($c,self::ID,'2024-02',1)['next']);
        self::assertSame([], $api->transactions($c,self::ID,'2024-02-01','2024-02-29',1,'pending')['items']);
        foreach (['statements','transaction'] as $name) {
            try {
                if ($name === 'statements') $api->statements(self::CONFIG,self::ID,'2024-02',1);
                else $api->transaction(self::CONFIG,self::ID,self::OTHER);
                self::fail('Bank access must be enabled');
            } catch (\DomainException $e) { self::assertSame('Bank access disabled.', $e->getMessage()); }
        }
        $this->expectException(\DomainException::class);
        $api->transaction($c, self::OTHER, self::ID);
    }

    public function testForeignBankDataIsRejectedEvenOnAnAuthorizedAccountRequest(): void {
        $api = $this->api(function ($method, $path) {
            if ($path === 'organization') return [200, ['organization'=>['bank_accounts'=>[['id'=>self::ID]]]]];
            $row = ['id'=>self::OTHER,'bank_account_id'=>self::OTHER];
            return str_starts_with($path, 'statements?') ? [200, ['statements'=>[$row]]] : [200, ['transaction'=>$row]];
        });
        $c = self::CONFIG + ['bank_read'=>true];
        foreach (['statement','transaction'] as $name) {
            try {
                if ($name === 'statement') $api->statements($c,self::ID,'2024-02',1);
                else $api->transaction($c,self::ID,self::OTHER,true);
                self::fail('Foreign bank data exposed.');
            } catch (\DomainException $e) { self::assertSame('Bank account access denied.', $e->getMessage()); }
        }
    }

    public function testAttachmentIsResolvedFromAuthorizedSupplierInvoice(): void {
        $api = $this->api(function ($method, $path) {
            if ($path === 'supplier_invoices/' . self::ID) return [200, ['supplier_invoice'=>['id'=>self::ID, 'attachment_id'=>self::OTHER]]];
            self::assertSame('attachments/' . self::OTHER, $path);
            return [200, ['attachment'=>['id'=>self::OTHER, 'url'=>'https://example.test/file.pdf']]];
        });
        self::assertSame(['url'=>'https://example.test/file.pdf'], $api->attachment(self::CONFIG, self::ID));
    }

    public function testSupplierNetworkProvenanceAndPagination(): void {
        $api = $this->api(function ($method, $path) {
            self::assertSame('supplier_invoices?page=2&per_page=25', $path);
            return [200, ['supplier_invoices'=>[
                ['id'=>self::ID,'source_type'=>'direct_upload','is_einvoice'=>true],
                ['id'=>self::OTHER,'source_type'=>'e_invoicing'],
            ], 'meta'=>['next_page'=>3]]];
        });
        $page = $api->suppliers(self::CONFIG, 2);
        self::assertSame([false,true], array_column($page['items'], 'network'));
        self::assertSame(3, $page['next']);
    }

    private static function sale(int $id, string $number, int $cents, array $events = [201]): array {
        return [
            'id' => sprintf('00000000-0000-4000-8000-%012d', $id),
            'number' => $number, 'status' => 'unpaid', 'issue_date' => '2024-02-29',
            'client' => ['name' => 'Customer', 'email' => 'private@example.test'],
            'total_amount_cents' => $cents, 'currency' => 'EUR', 'invoice_url' => 'private',
            'einvoicing_lifecycle_events' => array_map(fn($code) => ['status_code' => $code], $events),
        ];
    }

    private static function local(int $id, string $number, int $cents, ?string $remoteId = null): array {
        return ['id' => $id, 'number' => $number, 'date' => '2024-02-29', 'currency' => 'EUR',
            'customer' => 'Customer', 'amountCents' => $cents, 'remoteId' => $remoteId];
    }

    public function testIssuedIncludesImportsButOnlyEventsProveTransmission(): void {
        $api = $this->api(function ($method, $path) {
            self::assertSame('get', $method);
            self::assertStringStartsWith('client_invoices?', $path);
            parse_str(parse_url($path, PHP_URL_QUERY), $params);
            self::assertSame('false', $params['exclude_imported']);
            self::assertSame('unpaid,paid,canceled', $params['filter']['status']);
            self::assertSame('25', $params['per_page']);
            return [200, ['client_invoices' => [
                self::sale(1, 'A', 335),
                self::sale(2, 'B', 100, [200]),
                self::sale(3, 'C', 200, [200, 201, 213]),
                self::sale(4, 'D', 0, []) + ['einvoicing_status' => 'sent'],
                array_replace(self::sale(5, 'E', 40), ['status' => 'draft']),
            ], 'meta' => ['next_page' => 2]]];
        });
        $result = $api->issued(self::CONFIG, 1);
        self::assertSame(2, $result['next']);
        self::assertSame(['Transmitted', 'Accepted for processing', 'Rejected', ''], array_column($result['items'], 'delivery'));
        self::assertSame([335, 100, 200, 0], array_column($result['items'], 'amountCents'));
        self::assertStringNotContainsString('private', json_encode($result));
    }

    public function testExpensesUseBothPagesSignedCreditNotesAndSeparateNonNetworkCopies(): void {
        $api = $this->api(function ($method, $path) {
            self::assertSame('get', $method);
            if (str_starts_with($path, 'client_invoices?')) return [200, ['client_invoices' => []]];
            parse_str(parse_url($path, PHP_URL_QUERY), $params);
            self::assertSame('100', $params['per_page']);
            $invoice = static fn($id, $amount) => [
                'id' => self::sale($id, '', 0)['id'], 'issue_date' => '2024-02-29',
                'source_type' => 'e_invoicing', 'supplier_name' => 'Vendor', 'invoice_number' => 'S' . $id,
                'supplier_id' => '00000000-0000-0000-0000-000000000000',
                'status' => 'to_review', 'total_amount' => ['value' => $amount, 'currency' => 'EUR'],
            ];
            if ($params['page'] === '1') return [200, ['supplier_invoices' => [
                $invoice(1, '15.60'),
                $invoice(2, '0.1') + ['is_credit_note' => true, 'is_attachment_invoice' => false],
                $invoice(3, '-0.20') + ['is_credit_note' => true],
                $invoice(4, 'abc'), $invoice(5, null),
                array_replace($invoice(6, '8.99'), ['issue_date' => null]),
                array_replace($invoice(7, '9.99'), ['issue_date' => '2024-03-01']),
            ], 'meta' => ['next_page' => 2]]];
            return [200, ['supplier_invoices' => [
                array_replace($invoice(8, '15.60'), ['source_type' => 'direct_upload', 'invoice_number' => 'S1', 'is_einvoice' => true]),
                array_replace($invoice(9, '20'), ['status' => 'rejected']),
                $invoice(10, '12') + ['attachment_category' => 'CARD_RECEIPT'],
                $invoice(11, '10') + ['einvoicing_lifecycle_events' => [['status_code' => 210]]],
                $invoice(13, '100') + ['is_attachment_invoice' => false],
                array_replace($invoice(12, '0.30'), ['source_type' => 'email', 'invoice_number' => 'S1', 'supplier_name' => 'Other vendor']),
            ]]];
        });
        $db = $this->createMock(Bdd::class);
        $db->expects(self::once())->method('finalizedFranceInvoicesForComparison')->with(8, 'test-org', '2024-02')->willReturn([]);
        $data = (new InvoiceComparison($api, $db))->forMonth(self::CONFIG, 8, '2024-02');
        self::assertSame(1, $data['undated']);
        self::assertSame(2, $data['incomplete']);
        self::assertCount(1, $data['groups']);
        $group = $data['groups'][0];
        self::assertSame('received', $group['flow']);
        self::assertSame(1530, $group['networkCents']);
        self::assertSame(1590, $group['referenceCents']);
        self::assertSame(-60, $group['differenceCents']);
        self::assertSame(['match', 'referenceOnly', 'networkOnly', 'networkOnly'], array_column($group['rows'], 'reason'));
    }

    public function testSalesKeepOffsettingDifferencesMissingAndUnconfirmedInvoicesVisible(): void {
        $api = $this->api(function ($method, $path) {
            if (str_starts_with($path, 'supplier_invoices?')) return [200, ['supplier_invoices' => []]];
            return [200, ['client_invoices' => [
                self::sale(1, 'A', 101), self::sale(2, 'B', 99),
                self::sale(3, 'C', 100, [200]), self::sale(4, 'D', 200, [201, 210]),
                self::sale(5, 'Q', 300), self::sale(6, 'G', 75, []),
                array_replace(self::sale(7, 'H', 25), ['status' => 'canceled']),
                array_replace(self::sale(8, 'USD', 50), ['currency' => 'USD']),
            ]]];
        });
        $db = $this->createMock(Bdd::class);
        $db->method('finalizedFranceInvoicesForComparison')->willReturn([
            self::local(1, 'A', 100, self::ID), self::local(2, 'B', 100),
            self::local(3, 'C', 100), self::local(4, 'D', 200),
            self::local(5, 'G', 75), self::local(6, 'H', 25),
            self::local(7, 'I', 20), self::local(8, 'USD', 60),
        ]);
        $groups = (new InvoiceComparison($api, $db))->forMonth(self::CONFIG, 8, '2024-02')['groups'];
        self::assertSame(['EUR', 'USD'], array_column($groups, 'currency'));
        self::assertSame([500, 50], array_column($groups, 'networkCents'));
        self::assertSame([680, 0], array_column($groups, 'referenceCents'));
        self::assertSame([-180, 50], array_column($groups, 'differenceCents'));
        self::assertSame(['amount', 'amount', 'Accepted for processing', 'Rejected', 'unconfirmed', 'canceled',
            'referenceOnly', 'currency', 'networkOnly'], array_column($groups[0]['rows'], 'reason'));
        self::assertSame([1, -1, -100, -200, -75, -25, -20, -60, 300], array_column($groups[0]['rows'], 'differenceCents'));
    }

    public function testTrackingWinsOverNumberAndDuplicatesCannotGiveFalseMatches(): void {
        $api = $this->api(function ($method, $path) {
            if (str_starts_with($path, 'supplier_invoices?')) return [200, ['supplier_invoices' => []]];
            return [200, ['client_invoices' => [self::sale(1, 'A', 100), self::sale(2, 'B', 200), self::sale(3, 'B', 200)]]];
        });
        $db = $this->createMock(Bdd::class);
        $db->method('finalizedFranceInvoicesForComparison')->willReturn([
            self::local(1, 'A', 100), self::local(2, 'X', 100, self::ID), self::local(3, 'B', 200),
        ]);
        $group = (new InvoiceComparison($api, $db))->forMonth(self::CONFIG, 8, '2024-02')['groups'][0];
        self::assertSame(500, $group['networkCents']);
        self::assertSame(400, $group['referenceCents']);
        $rows = array_column($group['rows'], 'reason', 'invoice');
        self::assertSame('number', $rows[2]);
        self::assertSame('referenceOnly', $rows[1]);
        self::assertSame('duplicate', $rows[3]);
    }

    public function testComparisonRefusesPartialTotalsOnFailedOrInconsistentPagination(): void {
        foreach (['rateLimit', 'repeated', 'broken', 'truncated', 'missingMeta'] as $problem) {
            $api = $this->api(function ($method, $path) use ($problem) {
                if (str_starts_with($path, 'supplier_invoices?')) return [200, ['supplier_invoices' => []]];
                if (str_contains($path, 'page=1&')) return [200, ['client_invoices' => [self::sale(1, 'A', 30)], 'meta' => ['next_page' => 2]]];
                if ($problem === 'rateLimit') return [429, ['message' => 'sensitive']];
                if ($problem === 'missingMeta') {
                    return [200, ['client_invoices' => array_map(fn($id) => self::sale($id, "F-$id", 100), range(2, 101))]];
                }
                if ($problem === 'truncated') return [200, ['client_invoices' => [], 'meta' => ['total_count' => 3]]];
                if ($problem === 'broken') return [200, ['client_invoices' => [], 'meta' => ['next_page' => 2]]];
                return [200, ['client_invoices' => [self::sale(1, 'A', 30)]]];
            });
            try {
                (new InvoiceComparison($api, $this->createMock(Bdd::class)))->forMonth(self::CONFIG, 8, '2024-02');
                self::fail('Expected comparison to fail.');
            } catch (\RuntimeException $error) {
                self::assertSame($problem === 'rateLimit' ? 429 : 0, $error->getCode());
                self::assertStringNotContainsString('sensitive', $error->getMessage());
            }
        }
    }

    public function testOtherCompanyAndSharedUserCannotReadOrganizationCredentials(): void {
        $session = $this->createMock(ISession::class);
        $session->method('get')->willReturn(8);
        $records = $this->createMock(Bdd::class);
        $records->method('getCompaniesList')->willReturn([['id'=>8],['id'=>9]]);
        $records->method('getCompaniesOwner')->willReturn([['id'=>9]]);
        $db = $this->createMock(IDBConnection::class);
        $db->expects(self::never())->method('getQueryBuilder');
        $provider = new ElectronicInvoiceProviderService($db, $session, $records, 'member', $this->createMock(ICrypto::class));
        foreach ([8,9] as $id) {
            try { $provider->requireQontoAccess($id); self::fail('Expected denial.'); }
            catch (\DomainException $e) { self::assertSame('Company access denied.', $e->getMessage()); }
        }
    }
}
