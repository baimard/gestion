<?php

namespace OCA\Gestion\Service;

use OCP\IDBConnection;
use OCP\ISession;
use OCP\Security\ICrypto;
use OCA\Gestion\Db\Bdd;

class ElectronicInvoiceProviderService {
    private const TABLE = 'gestion_configuration';
    private const PROVIDERS = [
        'qonto' => ['label' => 'Qonto', 'required' => ['login', 'client_secret']],
        'iopole' => [
            'label' => 'Iopole',
            'required' => ['client_id', 'client_secret', 'customer_id', 'base_url', 'auth_url'],
        ],
    ];

    public function __construct(
        private IDBConnection $db,
        private ISession $session,
        private Bdd $myDb,
        private $UserId,
        private ICrypto $crypto,
    ) {
    }

    public function getProviders(): array {
        return self::PROVIDERS;
    }

    private function currentCompany(): int {
        $companyId = (int)$this->session->get('CurrentCompany');
        if (!$this->UserId || $companyId <= 0 || !in_array((string)$companyId, array_map('strval', array_column($this->myDb->getCompaniesList($this->UserId), 'id')), true)) {
            throw new \DomainException('Company access denied.');
        }
        return $companyId;
    }

    private function canConfigure(int $companyId): bool {
        return in_array((string)$companyId, array_map('strval', array_column($this->myDb->getCompaniesOwner($this->UserId), 'id')), true);
    }

    /** Only server-side delivery may read the stored secret. */
    private function readConfiguration(int $companyId): array {
        $qb = $this->db->getQueryBuilder();
        $row = $qb->select('einvoice_provider', 'einvoice_provider_config')
            ->from(self::TABLE)
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($companyId)))
            ->executeQuery()->fetch();
        $provider = trim((string)($row['einvoice_provider'] ?? ''));
        $credentials = json_decode((string)($row['einvoice_provider_config'] ?? ''), true);
        if (!is_array($credentials)) $credentials = [];
        return ['provider' => $provider, 'credentials' => $credentials, 'configured' => $this->isComplete($provider, $credentials)];
    }

    public function getCurrentConfiguration(): array {
        $companyId = $this->currentCompany();
        $config = $this->readConfiguration($companyId);
        $config['canConfigure'] = $this->canConfigure($companyId);
        $config['secretStored'] = $config['canConfigure'] && !empty($config['credentials']['client_secret']);
        if (!$config['canConfigure']) $config['credentials'] = [];
        unset($config['credentials']['client_secret'], $config['credentials']['secret_encrypted']);
        return $config;
    }

    public function saveCurrentConfiguration(string $provider, array $credentials, ?int $expectedCompany = null): array {
        $provider = strtolower(trim($provider));
        $companyId = $this->currentCompany();
        if (($expectedCompany !== null && $expectedCompany !== $companyId) || ($provider === 'qonto' && $expectedCompany === null)) {
            throw new \DomainException('The selected company changed.');
        }
        if (!$this->canConfigure($companyId)) throw new \DomainException('Only the company owner can configure the electronic invoice platform.');
        if ($provider !== '' && !BillingMode::allowsFacturX($this->myDb->requireRecord('configuration', $companyId, $companyId)['billing_mode'])) {
            throw new \DomainException('This billing mode does not support an electronic invoicing platform.');
        }
        if ($provider !== '' && !isset(self::PROVIDERS[$provider])) throw new \InvalidArgumentException('Unsupported electronic invoice provider.');
        if ($provider === 'qonto' && $this->myDb->requireRecord('configuration', $companyId, $companyId)['billing_mode'] !== 'france') {
            throw new \DomainException('Qonto requires the France profile.');
        }
        $previous = $this->readConfiguration($companyId);
        $sanitized = [];
        if ($provider !== '') {
            foreach (self::PROVIDERS[$provider]['required'] as $key) {
                if (isset($credentials[$key]) && !is_string($credentials[$key])) throw new \InvalidArgumentException('Invalid platform credential.');
                $sanitized[$key] = trim($credentials[$key] ?? '');
                if (strlen($sanitized[$key]) > 4096) throw new \InvalidArgumentException('Platform credential is too long.');
            }
            if ($provider === 'qonto') {
                if (!preg_match('/^[A-Za-z0-9._-]+$/D', $sanitized['login']) || preg_match('/[[:cntrl:]]/', $sanitized['client_secret'])) {
                    throw new \InvalidArgumentException('Invalid Qonto API credentials.');
                }
                if ($sanitized['client_secret'] === '' && $sanitized['login'] !== ($previous['credentials']['login'] ?? null)) {
                    throw new \InvalidArgumentException('Enter the organization API key for this login.');
                }
                $sanitized['bank_read'] = ($credentials['bank_read'] ?? false) === true;
            }
            // An empty password input means keep the stored secret; disabling the provider clears it.
            if ($sanitized['client_secret'] === '' && $previous['provider'] === $provider) {
                $sanitized['client_secret'] = $previous['credentials']['client_secret'] ?? '';
                if (($previous['credentials']['secret_encrypted'] ?? false) === true) {
                    $sanitized['secret_encrypted'] = true;
                }
            }
            $sanitized = ProviderSecret::protect($sanitized, $this->crypto);
            foreach (['base_url', 'auth_url'] as $key) {
                if (!empty($sanitized[$key])) ProviderUrlPolicy::validate($sanitized[$key]);
            }
        }
        $qb = $this->db->getQueryBuilder();
        $qb->update(self::TABLE)
            ->set('einvoice_provider', $qb->createNamedParameter($provider))
            ->set('einvoice_provider_config', $qb->createNamedParameter(json_encode($sanitized, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)))
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($companyId)))
            ->executeStatement();
        $this->myDb->recordHistory($companyId, 'provider', 'configuration', $companyId, ['provider' => $provider]);
        return $this->getCurrentConfiguration();
    }

    public function requireQontoAccess(int $company): array {
        if ($this->currentCompany() !== $company || !$this->canConfigure($company)
            || $this->myDb->requireRecord('configuration', $company, $company)['billing_mode'] !== 'france') {
            throw new \DomainException('Company access denied.');
        }
        return $this->credentialsFor($company, 'qonto');
    }

    public function requireProvider(string $provider): array {
        $company = $this->currentCompany();
        if ($provider === 'qonto') return $this->requireQontoAccess($company);
        return $this->credentialsFor($company, $provider);
    }

    private function credentialsFor(int $company, string $provider): array {
        $config = $this->readConfiguration($company);
        if ($config['provider'] !== $provider || !$config['configured']) {
            throw new \RuntimeException('The electronic invoice provider ' . $provider . ' is not configured for the current company.');
        }
        $credentials = $config['credentials'];
        if (($credentials['secret_encrypted'] ?? false) !== true) {
            throw new \RuntimeException('The electronic invoice credentials require migration.');
        }
        $credentials['client_secret'] = $this->crypto->decrypt($credentials['client_secret']);
        unset($credentials['secret_encrypted']);
        return $credentials;
    }

    private function isComplete(string $provider, array $credentials): bool {
        if ($provider === '' || !isset(self::PROVIDERS[$provider])) return false;
        foreach (self::PROVIDERS[$provider]['required'] as $key) {
            if (!isset($credentials[$key]) || !is_string($credentials[$key]) || trim($credentials[$key]) === '') return false;
        }
        return true;
    }
}
