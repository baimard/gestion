<?php
namespace OCA\Gestion\Controller;

use OCA\Gestion\Db\Bdd;
use OCA\Gestion\Service\CompanyService;
use OCA\Gestion\Service\TablePreferences;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\UseSession;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

final class TablePreferencesController extends Controller {
    public function __construct(string $appName, IRequest $request, private CompanyService $companies, private TablePreferences $preferences, private Bdd $db) {
        parent::__construct($appName, $request);
    }

    #[NoAdminRequired, UseSession]
    public function save(int $company, string $mode, string $name, array $state): DataResponse {
        $allowed = array_column($this->companies->getCompaniesList(), null, 'id');
        if (!$company || $company !== (int)$this->companies->getCurrentCompany() || !isset($allowed[$company]) || $mode !== ($allowed[$company]['billing_mode'] ?? 'global')) return new DataResponse([], 403);
        if (in_array($name, ['suppliers', 'issued', 'invoiceComparison', 'invoiceDifferences', 'transactions', 'statements'], true)) {
            if ($mode !== 'france' || !$this->companies->ownsCompany($company)) return new DataResponse([], 403);
            $config = json_decode($this->db->getConfiguration($company), true, 512, JSON_THROW_ON_ERROR)[0] ?? [];
            $permission = in_array($name, ['transactions', 'statements'], true) ? 'qonto_bank_read' : 'qonto_configured';
            if (empty($config[$permission])) return new DataResponse([], 403);
        }
        try {
            $this->preferences->save($company, $mode, $name, $state);
            return new DataResponse([]);
        } catch (\InvalidArgumentException $e) { return new DataResponse([], 400); }
    }
}
