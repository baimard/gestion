<?php
declare(strict_types=1);
namespace OCA\Gestion\Controller;

use OCA\Gestion\Service\ElectronicInvoiceProviderService;
use OCA\Gestion\Service\QontoApi;
use OCA\Gestion\Db\Bdd;
use OCA\Gestion\Service\QontoDelivery;
use OCA\Gestion\Service\QontoPaymentLinks;
use OCA\Gestion\Service\BankMatchSuggestions;
use OCA\Gestion\Service\InvoiceComparison;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\UseSession;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

class QontoController extends Controller {
    public function __construct(string $AppName, IRequest $request, private ElectronicInvoiceProviderService $providers,
        private QontoApi $api, private QontoDelivery $delivery, private Bdd $db,
        private QontoPaymentLinks $payments, private BankMatchSuggestions $matches, private InvoiceComparison $comparison) {
        parent::__construct($AppName, $request);
    }

    private function respond(int $company, callable $operation): DataResponse {
        try {
            $data = $operation($this->providers->requireQontoAccess($company));
            return new DataResponse($data, 200, ['Cache-Control' => 'no-store']);
        } catch (\DomainException $e) {
            return new DataResponse(['message' => $e->getMessage()], $e->getCode() === 409 ? 409 : 403);
        } catch (\InvalidArgumentException) {
            return new DataResponse(['message' => 'Invalid Qonto request.'], 400);
        } catch (\Throwable $e) {
            $status = in_array($e->getCode(), [401,403,429], true) ? $e->getCode() : 502;
            return new DataResponse(['message' => 'Qonto request failed.', 'status' => $status], $status);
        }
    }

    #[NoAdminRequired, UseSession]
    public function send(int $company, int $invoice): DataResponse {
        return $this->respond($company, fn($c) => $this->delivery->process($c, $company, $invoice, true));
    }

    #[NoAdminRequired, UseSession]
    public function status(int $company, int $invoice): DataResponse {
        return $this->respond($company, fn($c) => $this->delivery->process($c, $company, $invoice, false));
    }

    #[NoAdminRequired, UseSession]
    public function paymentLink(int $company, int $invoice): DataResponse {
        return $this->respond($company, fn($config) => $this->payments->forInvoice($config, $company, $invoice));
    }

    #[NoAdminRequired, UseSession]
    public function savePaymentLink(int $company, int $invoice, string $url): DataResponse {
        return $this->respond($company, fn($config) => $this->payments->forInvoice($config, $company, $invoice, $url));
    }

    #[NoAdminRequired, UseSession]
    public function suppliers(int $company, int $page = 1): DataResponse {
        return $this->respond($company, fn($c) => $this->api->suppliers($c, $page));
    }

    #[NoAdminRequired, UseSession]
    public function issued(int $company, int $page = 1): DataResponse {
        return $this->respond($company, fn($config) => $this->api->issued($config, $page));
    }

    #[NoAdminRequired, UseSession]
    public function comparison(int $company, string $month): DataResponse {
        return $this->respond($company, fn($config) => $this->comparison->forMonth($config, $company, $month));
    }

    #[NoAdminRequired, UseSession]
    public function attachment(int $company, string $invoice): DataResponse {
        return $this->respond($company, fn($c) => $this->api->attachment($c, $invoice));
    }

    #[NoAdminRequired, UseSession]
    public function accounts(int $company): DataResponse {
        return $this->respond($company, fn($c) => $this->api->accounts($c));
    }

    #[NoAdminRequired, UseSession]
    public function transactions(int $company, string $account, string $from, string $to, int $page = 1, string $status = 'completed'): DataResponse {
        return $this->respond($company, function ($c) use ($company,$account,$from,$to,$page,$status) {
            $data = $this->api->transactions($c, $account, $from, $to, $page, $status);
            $links = $this->db->bankLinks($company, QontoApi::accountScope($c['login'], $account), array_column($data['items'],'id'));
            foreach ($data['items'] as &$row) $row['invoice'] = $links[$row['id']] ?? null;
            return $data;
        });
    }

    #[NoAdminRequired, UseSession]
    public function transaction(int $company, string $account, string $movement): DataResponse {
        return $this->respond($company, function ($c) use ($company,$account,$movement) {
            $details = $this->api->transaction($c, $account, $movement, true);
            $links = $this->db->bankLinks($company, QontoApi::accountScope($c['login'], $account), [$movement]);
            return [
                'attachments' => $details['attachments'], 'vat' => $details['vat'], 'currency' => $details['currency'],
                'invoice' => $links[$movement] ?? null,
                'suggestions' => isset($links[$movement]) ? [] : $this->matches->forCredit($company, $details),
            ];
        });
    }

    #[NoAdminRequired, UseSession]
    public function linkInvoice(int $company, string $account, string $movement, int $invoice, int $expected): DataResponse {
        return $this->respond($company, function ($c) use ($company,$account,$movement,$invoice,$expected) {
            $this->api->transaction($c, $account, $movement);
            $this->db->changeBankLink($company, $c['login'], $account, $movement, $invoice, $expected);
            return ['saved'=>true];
        });
    }

    #[NoAdminRequired, UseSession]
    public function invoiceChoices(int $company, string $search = '', int $page = 1): DataResponse {
        return $this->respond($company, function ($c) use ($company,$search,$page) {
            if (($c['bank_read'] ?? false) !== true) throw new \DomainException('Bank access disabled.');
            return $this->db->bankInvoiceChoices($company, trim($search), $page);
        });
    }

    #[NoAdminRequired, UseSession]
    public function statements(int $company, string $account, string $month, int $page = 1): DataResponse {
        return $this->respond($company, fn($c) => $this->api->statements($c, $account, $month, $page));
    }
}
