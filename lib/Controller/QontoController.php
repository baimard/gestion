<?php
declare(strict_types=1);
namespace OCA\Gestion\Controller;

use OCA\Gestion\Service\ElectronicInvoiceProviderService;
use OCA\Gestion\Service\QontoApi;
use OCA\Gestion\Service\QontoDelivery;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\UseSession;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

class QontoController extends Controller {
    public function __construct(string $AppName, IRequest $request, private ElectronicInvoiceProviderService $providers,
        private QontoApi $api, private QontoDelivery $delivery) {
        parent::__construct($AppName, $request);
    }

    private function respond(int $company, callable $operation): DataResponse {
        try {
            $data = $operation($this->providers->requireQontoAccess($company));
            return new DataResponse($data, 200, ['Cache-Control' => 'no-store']);
        } catch (\DomainException $e) {
            return new DataResponse(['message' => $e->getMessage()], 403);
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
    public function suppliers(int $company, int $page = 1): DataResponse {
        return $this->respond($company, fn($c) => $this->api->suppliers($c, $page));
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
    public function transactions(int $company, string $account, string $from, string $to, int $page = 1): DataResponse {
        return $this->respond($company, fn($c) => $this->api->transactions($c, $account, $from, $to, $page));
    }
}
