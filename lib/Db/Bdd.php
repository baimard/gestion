<?php
namespace OCA\Gestion\Db;

use OCA\Gestion\Service\VatExemptionReasonCatalog;
use OCP\IDBConnection;
use OCP\IL10N;
use OCA\Gestion\Service\BillingMode;
use OCA\Gestion\Service\QuebecTaxes;
use OCA\Gestion\Service\StoredText;
use OCA\Gestion\Service\CompanyTaxes;
use OCA\Gestion\Service\CommercialMath;
use OCA\Gestion\Service\FacturXService;
use OCA\Gestion\Service\BackupFormat;
use OCA\Gestion\Service\QontoDelivery;
use OCA\Gestion\Service\QontoApi;
use OCA\Gestion\Service\DocumentTemplatePolicy;
use OCA\Gestion\Service\InvoicePaymentMeans;
use OCA\Gestion\Service\LogoImage;
use OCA\Gestion\Service\FileService;
use OCA\Gestion\Service\SenderProfile;

class Bdd {
    private IDBConnection $db;
    private array $whiteColumn;
    private array $whiteTable;
    private String $tableprefix;
    private $l;
    private ?string $actor;
    private \OCP\IConfig $config;
    private const EDITABLE = [
        'client' => ['entreprise','nom','prenom','legal_one','telephone','mail','adresse','zip_code','city_name','country_code','company_identification','vat_number'],
        'devis' => ['date','num','id_client','version','mentions','comment','delay','quebec_tax'],
        'facture' => ['date','date_paiement','type_paiement','status_paiement'],
        'produit_devis' => ['produit_id','quantite','comment','discount','quebec_tax'],
        'produit' => ['reference','description','prix_unitaire','vat','vat_category','header','quebec_tax'],
    ];

    public function __construct(IDbConnection $db,
                                IL10N $l, $UserId = null, ?\OCP\IConfig $config = null, private ?FileService $files = null) {
        $this->config = $config ?? \OCP\Server::get(\OCP\IConfig::class);
        $this->actor = $UserId;
        $this->whiteColumn = array("date", "num", "id_client", "entreprise", "nom", "prenom", "legal_one", "telephone", "mail", "adresse", "produit_id", "quantite", "date_paiement", "type_paiement", "id_devis", "reference", "description", "prix_unitaire", "legal_two", "path", "tva_default", "mentions_default", "version", "mentions", "comment", "status_paiement", "devise", "auto_invoice_number", "changelog", "format", "comment", "user_id", "facture_prefixe", "id_configuration", "delay", "header","vat", "vat_category", "vat_number", "zip_code", "city_name", "country_code","iban", "company_identification", "logo_width", "logo_header_width", "logo_footer_width", "logo_height", "logo_header_height", "logo_footer_height", "price_decimals", "quantity_decimals", "discount" );
        $this->whiteTable = array("client", "devis", "produit_devis", "facture", "produit", "configuration");
        $this->tableprefix = '*PREFIX*' ."gestion_";
        $this->db = $db;
        $this->l = $l;
    }

    public function getConfiguration($idNextcloud){
        $sql = "SELECT * FROM ".$this->tableprefix."configuration WHERE id = ?";
        $rows = $this->execSQLNoJsonReturn($sql, array($idNextcloud));
        foreach ($rows as &$row) {
            $credentials = json_decode((string)($row['einvoice_provider_config'] ?? ''), true);
            $row['qonto_configured'] = ($row['einvoice_provider'] ?? '') === 'qonto'
                && !empty($credentials['login']) && !empty($credentials['client_secret'])
                && ($credentials['secret_encrypted'] ?? false) === true;
            $row['qonto_bank_read'] = $row['qonto_configured'] && ($credentials['bank_read'] ?? false) === true;
            unset($row['einvoice_provider_config'], $row['sender_profiles']);
        }
        return json_encode($rows);
    }

    public function getCompaniesList($User){
        $sql = "SELECT id, entreprise, billing_mode FROM ".$this->tableprefix."configuration WHERE id_nextcloud = ? OR id in (SELECT id_configuration FROM ".$this->tableprefix."conf_share WHERE id_nextcloud = ?)";
        return $this->execSQLNoJsonReturn($sql, array($User, $User));
    }

    public function getCompaniesOwner($User){
        $sql = "SELECT id FROM ".$this->tableprefix."configuration WHERE id_nextcloud = ?";
        return $this->execSQLNoJsonReturn($sql, array($User));
    }

    public function getTaxCatalog(int $company): array {
        $rows = $this->execSQLNoJsonReturn('SELECT tax_catalog FROM ' . $this->tableprefix . 'configuration WHERE id = ?', [$company]);
        return CompanyTaxes::catalog($rows[0]['tax_catalog'] ?? null);
    }

    public function saveCompanyTax(int $company, string $owner, string $id, string $name, string $rate, bool $remove = false): string {
        return $this->companyMutation($company, function () use ($company, $owner, $id, $name, $rate, $remove): string {
            $row = $this->requireRecord('configuration', $company, $company);
            if ($row['id_nextcloud'] !== $owner || !CompanyTaxes::supported($row['billing_mode'])) {
                throw new \DomainException('Cannot manage taxes for this company.');
            }
            $catalog = CompanyTaxes::catalog($row['tax_catalog']);
            if (($id !== '' || $remove) && !isset($catalog[$id])) throw new \InvalidArgumentException('Tax not found in this company.');
            if ($remove) {
                foreach (['produit', 'devis'] as $table) {
                    if ($this->execSQLNoJsonReturn('SELECT id FROM ' . $this->tableprefix . $table
                        . ' WHERE id_configuration = ? AND custom_tax_ids LIKE ?', [$company, '%"' . $id . '"%'])) {
                        throw new \DomainException('This tax is still used by a product or quote.');
                    }
                }
                unset($catalog[$id]);
            } else {
                $definition = CompanyTaxes::definition($name, $rate);
                foreach ($catalog as $key => $tax) {
                    if ($key !== $id && mb_strtolower($tax['name']) === mb_strtolower($definition['name'])) {
                        throw new \InvalidArgumentException('A tax with this name already exists.');
                    }
                }
                $id = $id !== '' ? $id : bin2hex(random_bytes(16));
                $catalog[$id] = $definition;
            }
            $this->db->executeStatement('UPDATE ' . $this->tableprefix . 'configuration SET tax_catalog = ? WHERE id = ?',
                [json_encode($catalog, JSON_THROW_ON_ERROR), $company]);
            $this->recordHistory($company, 'update', 'configuration', $company, ['tax' => $id, 'definition' => $catalog[$id] ?? null]);
            return $id;
        });
    }

    public function selectCompanyTaxes(int $company, string $table, int $id, array $ids): void {
        if (!in_array($table, ['produit', 'devis'], true)) throw new \InvalidArgumentException('Invalid tax selection target.');
        $this->companyMutation($company, function () use ($company, $table, $id, $ids): void {
            $this->guardDocument($table, $id, $company);
            $configuration = $this->requireRecord('configuration', $company, $company);
            $mode = $table === 'devis' ? $this->requireRecord($table, $id, $company)['billing_mode'] : $configuration['billing_mode'];
            if (!CompanyTaxes::supported($mode)) throw new \DomainException('Custom taxes are unavailable in this billing mode.');
            $selection = CompanyTaxes::selection($ids, CompanyTaxes::catalog($configuration['tax_catalog']));
            $this->execSQLNoData('UPDATE ' . $this->tableprefix . $table . ' SET custom_tax_ids = ? WHERE id = ? AND id_configuration = ?',
                [json_encode($selection, JSON_THROW_ON_ERROR), $id, $company]);
        });
    }

    private function logoFiles(): FileService {
        return $this->files ??= \OCP\Server::get(FileService::class);
    }

    // Called with the company row locked. Identical images are stored once per company.
    private function archiveCompanyLogos(int $company, string $owner): string {
        $logos = $this->logoFiles()->getCompanyLogos($company, $owner, true);
        if (!array_diff($logos, ['nothing'])) return '';
        $images = json_encode($logos, JSON_THROW_ON_ERROR);
        $digest = hash('sha256', $images);
        $archive = $this->tableprefix . 'logo_archive';
        if (!$this->execSQLNoJsonReturn("SELECT id FROM $archive WHERE id_configuration = ? AND digest = ?", [$company, $digest])) {
            $this->db->executeStatement("INSERT INTO $archive (id_configuration, digest, images) VALUES (?, ?, ?)", [$company, $digest, $images]);
        }
        return $digest;
    }

    public function getArchivedCompanyLogos(int $company, string $digest): array {
        if ($digest === '') return array_fill_keys(array_keys(FileService::LOGO_FILES), 'nothing');
        $rows = $this->execSQLNoJsonReturn('SELECT images FROM ' . $this->tableprefix . 'logo_archive WHERE id_configuration = ? AND digest = ?', [$company, $digest]);
        if (!$rows) throw new \RuntimeException('Missing company logo snapshot.');
        return json_decode($rows[0]['images'], true, 4, JSON_THROW_ON_ERROR);
    }

    public function freezeLegacyCompanyLogos(int $company, string $owner): void {
        $this->companyMutation($company, function () use ($company, $owner): void {
            $row = $this->requireRecord('configuration', $company, $company);
            if ($owner === '' || $row['id_nextcloud'] !== $owner) throw new \DomainException('Company ownership required.');
            $invoices = $this->tableprefix . 'facture';
            $quotes = $this->tableprefix . 'devis';
            $lockedQuote = "id IN (SELECT id_devis FROM $invoices WHERE id_configuration = ? AND locked = 1)";
            $legacy = $this->execSQLNoJsonReturn("SELECT 1 WHERE EXISTS (SELECT id FROM $invoices WHERE id_configuration = ? AND locked = 1 AND logo_snapshot IS NULL)", [$company]);
            if (!$legacy && !$this->execSQLNoJsonReturn("SELECT 1 WHERE EXISTS (SELECT id FROM $quotes WHERE id_configuration = ? AND logo_snapshot IS NULL AND $lockedQuote)", [$company, $company])) return;
            $digest = $this->archiveCompanyLogos($company, $owner);
            $this->db->executeStatement("UPDATE $invoices SET logo_snapshot = ? WHERE id_configuration = ? AND locked = 1 AND logo_snapshot IS NULL", [$digest, $company]);
            $this->db->executeStatement("UPDATE $quotes SET logo_snapshot = ? WHERE id_configuration = ? AND logo_snapshot IS NULL AND $lockedQuote", [$digest, $company, $company]);
        });
    }

    public function changeCompanyLogo(int $company, string $position, ?string $upload): ?string {
        if (!isset(FileService::LOGO_FILES[$position])) throw new \InvalidArgumentException('Invalid logo position.');
        $png = $upload === null ? null : LogoImage::prepareUpload($upload);
        $owner = (string)$this->actor;
        // Commit the old images before touching Nextcloud Files. A storage failure can be retried.
        $this->freezeLegacyCompanyLogos($company, $owner);
        $this->companyMutation($company, function () use ($company, $owner, $png, $position): void {
            if ($this->requireRecord('configuration', $company, $company)['id_nextcloud'] !== $owner) throw new \DomainException('Company ownership required.');
            $this->logoFiles()->writeCompanyLogo($company, $position, $png);
        });
        return $png === null ? null : base64_encode($png);
    }

    public function getSenderProfiles(int $company): array {
        $rows = $this->execSQLNoJsonReturn(
            'SELECT sender_profiles FROM ' . $this->tableprefix . 'configuration WHERE id = ?', [$company]
        );
        return SenderProfile::decode($rows[0]['sender_profiles'] ?? null);
    }

    /** @return array<string, mixed> */
    public function getDocumentTemplateConfiguration(int $company): array {
        $rows = $this->execSQLNoJsonReturn('SELECT quote_template_layout, invoice_template_layout, quote_template_css, invoice_template_css
            FROM ' . $this->tableprefix . 'configuration WHERE id = ?', [$company]);
        if (!$rows) throw new \InvalidArgumentException('Record not found in this company.');
        return $rows[0];
    }

    public function saveDocumentTemplate(int $company, string $owner, string $type, string $layout, string $css): void {
        if (!in_array($type, ['quote', 'invoice'], true)) {
            throw new \InvalidArgumentException('Invalid document template type.');
        }
        $this->companyMutation($company, function () use ($company, $owner, $type, $layout, $css): void {
            $row = $this->requireRecord('configuration', $company, $company);
            if (!hash_equals((string)$row['id_nextcloud'], $owner)) {
                throw new \DomainException('Only the company owner can manage document templates.');
            }
            // Documents finalized before 4.0.2 still render the company's current template.
            $table = $type === 'quote' ? 'devis' : 'facture';
            $locked = $type === 'invoice' ? 'locked = 1'
                : 'id IN (SELECT id_devis FROM ' . $this->tableprefix . 'facture WHERE id_configuration = ? AND locked = 1)';
            $snapshot = json_encode(DocumentTemplatePolicy::companySettings($type, $row), JSON_THROW_ON_ERROR);
            $params = [$snapshot, $company];
            if ($type === 'quote') $params[] = $company;
            $this->db->executeStatement('UPDATE ' . $this->tableprefix . $table .
                ' SET template_snapshot = ? WHERE id_configuration = ? AND template_snapshot IS NULL AND ' . $locked, $params);
            $this->db->executeStatement(
                'UPDATE ' . $this->tableprefix . 'configuration SET ' . $type . '_template_layout = ?, ' . $type . '_template_css = ? WHERE id = ?',
                [$layout, $css, $company]
            );
            $this->recordHistory($company, 'update', 'configuration', $company, [
                'document_template' => $type,
                'custom_css' => $css !== '',
            ]);
        });
    }

    public function saveSenderProfile(int $company, string $owner, string $id, ?array $input): void {
        $this->companyMutation($company, function () use ($company, $owner, $id, $input): void {
            $row = $this->requireRecord('configuration', $company, $company);
            if ($row['id_nextcloud'] !== $owner) {
                throw new \DomainException('Only the company owner can manage sender profiles.');
            }
            $profiles = SenderProfile::decode($row['sender_profiles'] ?? null);
            if ($id !== '' && !isset($profiles[$id])) {
                throw new \InvalidArgumentException('Sender profile not found.');
            }
            if ($input === null) {
                if ($id === '') throw new \InvalidArgumentException('Sender profile not found.');
                foreach (['devis', 'facture'] as $table) {
                    if ($this->execSQLNoJsonReturn('SELECT 1 WHERE EXISTS (SELECT id FROM ' . $this->tableprefix . $table
                        . ' WHERE id_configuration = ? AND sender_profile = ?)', [$company, $id])) {
                        throw new \DomainException('This sender profile is still used by a document.');
                    }
                }
                $label = $profiles[$id]['label'];
                unset($profiles[$id]);
                $action = 'delete';
            } else {
                if ($id === '' && count($profiles) >= SenderProfile::MAX_COUNT) {
                    throw new \InvalidArgumentException('A company can have up to 12 sender profiles.');
                }
                $action = $id === '' ? 'create' : 'update';
                $id = $id === '' ? bin2hex(random_bytes(16)) : $id;
                if (isset($input['logo']) && $input['logo'] !== '') {
                    if (!is_string($input['logo'])) throw new \InvalidArgumentException('Invalid logo upload.');
                    $input['logo'] = base64_encode(LogoImage::prepareUpload($input['logo']));
                }
                $input['logo'] ??= $profiles[$id]['logo'] ?? '';
                $input['hide_company_logos'] ??= $profiles[$id]['hide_company_logos'] ?? false;
                $profile = SenderProfile::validate($input);
                if (isset($profiles[$id]) && $profiles[$id] !== $profile) {
                    // Preserve the last visible version on the first edit after finalization,
                    // including documents finalized before profile snapshots were introduced.
                    $old = json_encode($profiles[$id], JSON_THROW_ON_ERROR);
                    $quotes = $this->tableprefix . 'devis';
                    $invoices = $this->tableprefix . 'facture';
                    $this->db->executeStatement("UPDATE $quotes SET sender_snapshot = ? WHERE id_configuration = ? AND sender_profile = ? AND sender_snapshot IS NULL AND "
                        . $this->quoteLockExpression($quotes) . ' = 1', [$old, $company, $id]);
                    $this->db->executeStatement("UPDATE $invoices SET sender_snapshot = ? WHERE id_configuration = ? AND locked = 1 AND sender_snapshot IS NULL
                        AND (sender_profile = ? OR (sender_profile IS NULL AND id_devis IN (SELECT id FROM $quotes WHERE id_configuration = ? AND sender_profile = ?)))",
                        [$old, $company, $id, $company, $id]);
                }
                $profiles[$id] = $profile;
                $label = $profiles[$id]['label'];
            }
            $this->db->executeStatement(
                'UPDATE ' . $this->tableprefix . 'configuration SET sender_profiles = ? WHERE id = ?',
                [json_encode($profiles, JSON_THROW_ON_ERROR), $company]
            );
            $this->recordHistory($company, $action, 'configuration', $company, ['sender_profile' => $label]);
        });
    }

    public function setDocumentSenderProfile(int $company, string $table, int $document, ?string $id): void {
        if (!in_array($table, ['devis', 'facture'], true)) throw new \InvalidArgumentException('Unknown document type.');
        $this->companyMutation($company, function () use ($company, $table, $document, $id): void {
            $this->guardDocument($table, $document, $company);
            if ($id !== null && $id !== '' && !isset($this->getSenderProfiles($company)[$id])) {
                throw new \InvalidArgumentException('Sender profile not found.');
            }
            $this->db->executeStatement(
                'UPDATE ' . $this->tableprefix . $table . ' SET sender_profile = ? WHERE id = ? AND id_configuration = ?',
                [$id, $document, $company]
            );
            $this->recordHistory($company, 'update', $table, $document, ['sender_profile' => $id]);
        });
    }

    public function getUsersShared($idConfiguration){
        $sql = "SELECT id_nextcloud FROM ".$this->tableprefix."conf_share WHERE id_configuration = ?";
        return $this->execSQLNoJsonReturn($sql, array($idConfiguration));
    }

    public function getClients($idNextcloud){
        $sql = "SELECT * FROM ".$this->tableprefix."client WHERE id_configuration = ?";
        return $this->execSQL($sql, array($idNextcloud));
    }

    public function getClient($id,$idNextcloud){
        $sql = "SELECT * FROM ".$this->tableprefix."client WHERE id = ? AND id_configuration = ?";
        return $this->execSQL($sql, array($id,$idNextcloud));
    }

    public function getClientbyiddevis($id, $idNextcloud){
        $sql = "SELECT * FROM ".$this->tableprefix."devis as d, ".$this->tableprefix."client as c WHERE d.id_client = c.id AND d.id_configuration = c.id_configuration AND d.id = ? AND d.id_configuration = ?";
        return $this->execSQL($sql, array($id, $idNextcloud));
    }

    private function quoteLockExpression(string $alias): string {
        return 'CASE WHEN EXISTS (SELECT lf.id FROM ' . $this->tableprefix . 'facture lf WHERE lf.id_devis = ' . $alias . '.id AND lf.id_configuration = ' . $alias . '.id_configuration AND lf.locked = 1) THEN 1 ELSE 0 END';
    }

    public function isQuoteLocked(int $id, int $company): bool {
        return (bool)$this->execSQLNoJsonReturn('SELECT id FROM ' . $this->tableprefix . 'facture WHERE id_devis = ? AND id_configuration = ? AND locked = 1', [$id, $company]);
    }

    public function getDevis($idNextcloud){
        $sql = "SELECT ".$this->tableprefix."devis.id, ".$this->quoteLockExpression($this->tableprefix . 'devis')." AS locked, ".$this->tableprefix."devis.user_id, ".$this->tableprefix."devis.billing_mode, ".$this->tableprefix."client.entreprise, ".$this->tableprefix."client.nom, ".$this->tableprefix."client.prenom, ".$this->tableprefix."client.id as cid, ".$this->tableprefix."devis.num, ".$this->tableprefix."devis.date, ".$this->tableprefix."devis.version, ".$this->tableprefix."devis.mentions, ".$this->tableprefix."devis.delay FROM (".$this->tableprefix."devis LEFT JOIN ".$this->tableprefix."client on id_client = ".$this->tableprefix."client.id AND ".$this->tableprefix."devis.id_configuration = ".$this->tableprefix."client.id_configuration) WHERE ".$this->tableprefix."devis.id_configuration = ?;";
        return $this->execSQL($sql, array($idNextcloud));
    }

    public function getFactures($idNextcloud){
        $sql = "SELECT ".$this->tableprefix."facture.id, ".$this->tableprefix."facture.locked, ".$this->tableprefix."facture.user_id, ".$this->tableprefix."facture.num, ".$this->tableprefix."facture.date, ".$this->tableprefix."facture.issued_on, ".$this->tableprefix."devis.billing_mode, ".$this->tableprefix."devis.num as dnum, date_paiement, type_paiement, id_devis, nom, prenom, entreprise, ".$this->tableprefix."facture.version, status_paiement FROM (".$this->tableprefix."facture LEFT JOIN ".$this->tableprefix."devis on ".$this->tableprefix."facture.id_devis = ".$this->tableprefix."devis.id AND ".$this->tableprefix."facture.id_configuration = ".$this->tableprefix."devis.id_configuration) LEFT JOIN ".$this->tableprefix."client on ".$this->tableprefix."devis.id_client = ".$this->tableprefix."client.id AND ".$this->tableprefix."devis.id_configuration = ".$this->tableprefix."client.id_configuration  WHERE ".$this->tableprefix."facture.id_configuration = ?";
        $rows = $this->execSQLNoJsonReturn($sql, [$idNextcloud]);
        foreach ($rows as &$row) {
            if (!$row['locked']) {
                $row['type_paiement'] = InvoicePaymentMeans::normalizeTransfer((string)$row['type_paiement'], $row['billing_mode']);
            }
        }
        return $this->rowsToJson($rows);
    }

    public function getOneFacture($numfacture, $idNextcloud) {
        $sql = 'SELECT f.id, f.logo_snapshot, f.sender_snapshot, f.template_snapshot, f.issuer_snapshot, f.locked, f.version,
                f.num, f.date, f.issued_on, f.date_paiement, f.type_paiement, f.id_devis,
                f.sender_profile AS invoice_sender_profile, COALESCE(f.sender_profile, d.sender_profile) AS sender_profile,
                d.billing_mode, d.num AS dnum, d.comment,
                c.nom, c.prenom, c.entreprise, c.legal_one, c.mail, c.telephone, c.adresse, c.zip_code, c.city_name,
                c.country_code, c.company_identification, c.vat_number
            FROM ' . $this->tableprefix . 'facture f
            LEFT JOIN ' . $this->tableprefix . 'devis d ON f.id_devis = d.id AND f.id_configuration = d.id_configuration
            LEFT JOIN ' . $this->tableprefix . 'client c ON d.id_client = c.id AND d.id_configuration = c.id_configuration
            WHERE f.id = ? AND f.id_configuration = ?';
        return $this->execSQL($sql, [$numfacture, $idNextcloud]);
    }

    public function getProduits($idNextcloud){
        $sql = "SELECT * FROM ".$this->tableprefix."produit WHERE id_configuration = ?";
        return $this->execSQL($sql, array($idNextcloud));
    }

    public function getOneDevis($numdevis, $idNextcloud) {
        $sql = 'SELECT d.id AS devisid, d.custom_tax_ids, d.billing_mode, d.quebec_tax, d.template_snapshot,
                d.logo_snapshot, d.sender_snapshot, d.issuer_snapshot, d.sender_profile, ' . $this->quoteLockExpression('d') . ' AS locked,
                d.version, d.comment, d.date, d.num, d.id_client, d.delay,
                c.id AS clientid, c.nom, c.prenom, c.legal_one, c.entreprise, c.telephone, c.mail, c.adresse,
                c.zip_code, c.city_name, c.country_code, c.company_identification, c.vat_number
            FROM ' . $this->tableprefix . 'devis d
            LEFT JOIN ' . $this->tableprefix . 'client c ON d.id_client = c.id AND d.id_configuration = c.id_configuration
            WHERE d.id = ? AND d.id_configuration = ?';
        return $this->execSQL($sql, [$numdevis, $idNextcloud]);
    }

    private function pricedLines(int $company) {
        $query = $this->db->getQueryBuilder();
        return $query->selectAlias('p.quebec_tax', 'product_tax')
            ->selectAlias('d.quebec_tax', 'document_tax')
            ->selectAlias('p.custom_tax_ids', 'product_tax_ids')
            ->selectAlias('d.custom_tax_ids', 'quote_tax_ids')
            ->addSelect('pd.quebec_tax', 'pd.tax_snapshot', 'pd.custom_tax_snapshot')
            ->addSelect(
                'd.billing_mode',
                'p.header',
                'p.vat',
                'p.vat_category',
                'p.vat_exemption_reason_code',
                'p.vat_exemption_reason',
                'pd.quantite',
                'pd.discount',
                'p.prix_unitaire'
            )
            ->from('gestion_produit', 'p')
            ->innerJoin('p', 'gestion_produit_devis', 'pd', $query->expr()->eq('p.id', 'pd.produit_id'))
            ->innerJoin('pd', 'gestion_devis', 'd', $query->expr()->eq('d.id', 'pd.devis_id'))
            ->innerJoin('d', 'gestion_configuration', 'c', $query->expr()->eq('c.id', 'd.id_configuration'))
            ->where($query->expr()->eq('d.id_configuration', $query->createNamedParameter($company)))
            ->andWhere($query->expr()->eq('pd.id_configuration', 'd.id_configuration'))
            ->andWhere($query->expr()->eq('p.id_configuration', 'd.id_configuration'));
    }

    public function getListProduit($numdevis, $idNextcloud){
        $query = $this->pricedLines((int)$idNextcloud);
        $query->selectAlias('p.id', 'pid')
            ->selectAlias('pd.id', 'pdid')
            ->addSelect('p.reference', 'p.description', 'pd.comment', 'c.tax_catalog')
            ->andWhere($query->expr()->eq('d.id', $query->createNamedParameter($numdevis)))
            ->orderBy('pd.order', 'ASC');

        $rows = $this->fetchAll($query);
        $catalog = CompanyTaxes::catalog($rows[0]['tax_catalog'] ?? null);
        foreach ($rows as &$row) $row = $this->withLineTaxes($row, $catalog);
        return $this->rowsToJson($rows);
    }

    private function withLineTaxes(array $row, array $catalog): array {
        $row['product_tax_ids'] = json_decode($row['product_tax_ids'] ?? '[]', true, 16, JSON_THROW_ON_ERROR);
        $row['quote_tax_ids'] = json_decode($row['quote_tax_ids'] ?? '[]', true, 16, JSON_THROW_ON_ERROR);
        $row['custom_taxes'] = [];
        if (CompanyTaxes::supported($row['billing_mode']) && !$row['header']) {
            $row['custom_taxes'] = $row['custom_tax_snapshot'] === null
                ? CompanyTaxes::forLine($row, $catalog)
                : json_decode($row['custom_tax_snapshot'], true, 16, JSON_THROW_ON_ERROR);
        }
        if ($row['billing_mode'] === 'canada' && !$row['header']) {
            $row['tax_detail'] = $row['tax_snapshot'] === null
                ? QuebecTaxes::forLine($row)
                : json_decode($row['tax_snapshot'], true, 16, JSON_THROW_ON_ERROR);
        }
        unset($row['tax_catalog'], $row['tax_snapshot'], $row['custom_tax_snapshot']);
        return $row;
    }

    /** Stream one invoice at a time so VAT rounding stays local to the invoice. */
    public function finalizedInvoicesForTaxes(int $company): \Generator {
        $catalog = $this->getTaxCatalog($company);
        $query = $this->pricedLines($company);
        $query->addSelect('f.id', 'f.issued_on', 'f.date', 'f.issuer_snapshot', 'c.devise')
            ->innerJoin('d', 'gestion_facture', 'f', $query->expr()->eq('f.id_devis', 'd.id'))
            ->andWhere($query->expr()->eq('f.id_configuration', 'd.id_configuration'))
            ->andWhere($query->expr()->eq('f.locked', $query->createNamedParameter(1)))
            ->orderBy('f.id', 'ASC')
            ->addOrderBy('pd.order', 'ASC');

        $invoice = null;
        $result = $query->executeQuery();
        try {
            while (($row = $result->fetchAssociative()) !== false) {
                if ($row['header']) continue;
                if ($invoice === null || $invoice['id'] !== $row['id']) {
                    if ($invoice !== null) yield $invoice;
                    $issuer = json_decode($row['issuer_snapshot'] ?? '{}', true, 32, JSON_THROW_ON_ERROR);
                    $invoice = [
                        'id' => $row['id'],
                        'date' => $row['issued_on'] ?? $row['date'],
                        'mode' => $row['billing_mode'],
                        'devise' => $issuer['devise'] ?? $row['devise'],
                        'lines' => [],
                    ];
                }
                unset($row['issuer_snapshot']);
                $invoice['lines'][] = (object)$this->withLineTaxes($row, $catalog);
            }
            if ($invoice !== null) yield $invoice;
        } finally {
            $result->closeCursor();
        }
    }

    /** Keep every finalized invoice, including those with no Qonto tracking or no priced lines. */
    public function finalizedFranceInvoicesForComparison(int $company, string $login, string $month): array {
        $first = $month . '-01';
        $last = (new \DateTimeImmutable($first))->format('Y-m-t');
        $query = $this->db->getQueryBuilder();
        $expr = $query->expr();
        // The legacy date is text. Keep it separate from the DATE column on PostgreSQL.
        $inMonth = static fn(string $column) => $expr->andX(
            $expr->gte($column, $query->createNamedParameter($first)),
            $expr->lte($column, $query->createNamedParameter($last))
        );
        $query->select('f.id', 'f.num', 'f.issued_on', 'f.date', 'f.issuer_snapshot', 'c.devise',
                'buyer.entreprise', 'buyer.nom', 'buyer.prenom', 'delivery.remote_id',
                'p.header', 'p.vat', 'p.vat_category', 'p.vat_exemption_reason_code', 'p.vat_exemption_reason',
                'p.prix_unitaire', 'pd.quantite', 'pd.discount')
            ->selectAlias('p.id', 'product_id')
            ->from('gestion_facture', 'f')
            ->innerJoin('f', 'gestion_configuration', 'c', 'c.id = f.id_configuration')
            ->innerJoin('f', 'gestion_devis', 'd', 'd.id = f.id_devis AND d.id_configuration = f.id_configuration')
            ->leftJoin('d', 'gestion_client', 'buyer', 'buyer.id = d.id_client AND buyer.id_configuration = d.id_configuration')
            ->leftJoin('d', 'gestion_produit_devis', 'pd', 'pd.devis_id = d.id AND pd.id_configuration = d.id_configuration')
            ->leftJoin('pd', 'gestion_produit', 'p', 'p.id = pd.produit_id AND p.id_configuration = pd.id_configuration')
            ->leftJoin('f', 'gestion_qonto_delivery', 'delivery', 'delivery.invoice = f.id AND delivery.company = f.id_configuration'
                . ' AND delivery.account_hash = ' . $query->createNamedParameter(hash('sha256', $login)))
            ->where($expr->eq('f.id_configuration', $query->createNamedParameter($company)))
            ->andWhere($expr->eq('f.locked', $query->createNamedParameter(1)))
            ->andWhere($expr->eq('d.billing_mode', $query->createNamedParameter('france')))
            ->andWhere($expr->orX($inMonth('f.issued_on'), $expr->andX($expr->isNull('f.issued_on'), $inMonth('f.date'))))
            ->orderBy('f.id', 'ASC')
            ->addOrderBy('pd.order', 'ASC');

        $invoices = [];
        $facturX = new FacturXService();
        $result = $query->executeQuery();
        try {
            $row = $result->fetchAssociative();
            while ($row !== false) {
                $invoice = $row;
                $issuer = json_decode($invoice['issuer_snapshot'] ?? '{}', true, 32, JSON_THROW_ON_ERROR);
                $lines = [];
                do {
                    if ($row['product_id'] !== null && !$row['header']) $lines[] = (object)$row;
                    $row = $result->fetchAssociative();
                } while ($row !== false && $row['id'] === $invoice['id']);
                $invoices[] = [
                    'id' => (int)$invoice['id'],
                    'number' => StoredText::decode((string)$invoice['num']),
                    'date' => $invoice['issued_on'] ?? $invoice['date'],
                    'customer' => StoredText::decode($invoice['entreprise'] ?: trim($invoice['prenom'] . ' ' . $invoice['nom'])),
                    'amountCents' => (int)round($facturX->calculateTotals($lines)['totalTTC'] * 100),
                    'currency' => FacturXService::currency((object)['devise' => $issuer['devise'] ?? $invoice['devise']]),
                    'remoteId' => $invoice['remote_id'],
                ];
            }
        } finally {
            $result->closeCursor();
        }
        return $invoices;
    }

    public function addShareUser($idConfiguration, $idNextcloud){
        $sql = "INSERT INTO ".$this->tableprefix."conf_share (id_configuration, id_nextcloud) VALUES (?,?)";
        $this->execSQLNoData($sql, array($idConfiguration, $idNextcloud));
        return true;
    }

    public function delShareUser($idConfiguration, $idNextcloud){
        $sql = "DELETE FROM ".$this->tableprefix."conf_share WHERE id_configuration = ? AND id_nextcloud = ?";
        $this->execSQLNoData($sql, array($idConfiguration, $idNextcloud));
        return true;
    }

    public function importContact(int $company, array $client): bool {
        return $this->companyMutation($company, function () use ($company, $client) {
            $rows = $this->execSQLNoJsonReturn('SELECT mail, nom, prenom, entreprise FROM ' . $this->tableprefix . 'client WHERE id_configuration = ?', [$company]);
            foreach ($rows as $row) {
                if ((!empty($client['mail']) && strcasecmp($row['mail'], $client['mail']) === 0) ||
                    ($row['nom'] === $client['nom'] && $row['prenom'] === $client['prenom'] && $row['entreprise'] === $client['entreprise'])) throw new \DomainException('This contact is already a customer of this company.');
            }
            return $this->insertClient($company, $client);
        });
    }

    public function insertClient($idNextcloud, array $client = []){
        $sql = "INSERT INTO ".$this->tableprefix."client (id_configuration,nom,prenom,legal_one,entreprise,telephone,mail,adresse,zip_code,city_name,country_code,company_identification,vat_number) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)";
        $this->execSQLNoData($sql,array($idNextcloud,
                                            $client['nom'] ?? '',
                                            $client['prenom'] ?? '',
                                            '',
                                            $client['entreprise'] ?? '',
                                            $client['telephone'] ?? '',
                                            $client['mail'] ?? '',
                                            $client['adresse'] ?? '',
                                            $client['zip_code'] ?? '',
                                            $client['city_name'] ?? '',
                                            $client['country_code'] ?? $this->defaultClientCountry((int)$idNextcloud),
                                            '',
                                            ''
                                        )
                                    );
        return true;
    }

    private function defaultClientCountry(int $company): string {
        $mode = $this->requireRecord('configuration', $company, $company)['billing_mode'];
        if ($mode === 'canada') return 'CA';
        return BillingMode::allowsFacturX($mode) ? 'FR' : '';
    }

    public function insertDevis($idNextcloud){
        return $this->companyMutation((int)$idNextcloud, fn () => $this->createQuote($idNextcloud));
    }

    private function createQuote($idNextcloud){
        $company = $this->requireRecord('configuration', (int)$idNextcloud, (int)$idNextcloud);
        $last=0;
        $last = $this->lastinsertid("devis", $idNextcloud) + 1;

        $sql = "INSERT INTO ".$this->tableprefix."devis ( date,
                                                            id_configuration,
                                                            num,
                                                            id_client,
                                                            version,
                                                            mentions,
                                                            comment,
                                                            user_id,
                                                            delay, billing_mode, quebec_tax
                                                        )
                                                VALUES (?,?,?,0,'0.1',?,?,?,?,?,?);";
        $this->execSQLNoData($sql, array((new \DateTimeImmutable())->format('Y-m-d'),$idNextcloud,$this->l->t('Quote number'),$this->l->t('New'),'',$last,$this->l->t('Offer valid for 1 month from: '), $company['billing_mode'], $company['quebec_tax']));
        return true;
    }

    private function mutateInsertFacture($idNextcloud, int $devisId, $datePaiement = null): array {
        $quotes = $this->execSQLNoJsonReturn(
            "SELECT id, date, billing_mode FROM ".$this->tableprefix."devis WHERE id = ? AND id_configuration = ?",
            [$devisId, $idNextcloud]
        );
        if (empty($quotes)) {
            throw new \InvalidArgumentException('The quote does not exist.');
        }

        $last=0;
        $last = $this->lastinsertid("facture", $idNextcloud) + 1;

        $pref = $this->execSQLNoJsonReturn(
            "SELECT * FROM ".$this->tableprefix."configuration WHERE id = ?",
            array($idNextcloud)
        );

        $date = new \DateTimeImmutable();
        $paymentDate = $datePaiement ?: $date->modify('+1 month')->format('Y-m-d');

        $sql = "INSERT INTO ".$this->tableprefix."facture
        (date,issued_on,id_configuration,num,date_paiement,type_paiement,id_devis,user_id)
        VALUES
        (?, ?, ?, ?, ?, ?, ?, ?);";

        $this->execSQLNoData(
            $sql,
            array(
                $quotes[0]['date'],
                $date->format('Y-m-d'),
                $idNextcloud,
                $pref[0]['facture_prefixe']."-".$last,
                $paymentDate,
                $quotes[0]['billing_mode'] === 'canada' ? '30' : InvoicePaymentMeans::SEPA,
                $devisId,
                $last
            )
        );

        $invoice = $this->execSQLNoJsonReturn(
            "SELECT id FROM ".$this->tableprefix."facture WHERE user_id = ? AND id_configuration = ?",
            [$last, $idNextcloud]
        );
        return ['id' => (int)$invoice[0]['id']];
    }

    public function insertProduit($idNextcloud){
        $vat = $this->execSQLNoJsonReturn(
            "SELECT tva_default FROM ".$this->tableprefix."configuration WHERE id = ?",
            array($idNextcloud)
        )[0]['tva_default'];

        $vatCategory = (float)$vat === 0.0 ? 'E' : 'S';
        $exemptionReasonCode = $vatCategory === 'E'
            ? VatExemptionReasonCatalog::DEFAULT_CODE
            : null;
        $exemptionReason = $vatCategory === 'E'
            ? VatExemptionReasonCatalog::DEFAULT_REASON
            : null;
        $sql = "INSERT INTO ".$this->tableprefix."produit (id_configuration,reference,description,prix_unitaire,vat,vat_category,vat_exemption_reason_code,vat_exemption_reason) VALUES (?,?,?,0,?,?,?,?);";

        $this->execSQLNoData($sql, array(
            $idNextcloud,
            '',
            '',
            $vat,
            $vatCategory,
            $exemptionReasonCode,
            $exemptionReason
        ));

        return true;
    }

    private function mutateInsertProduitDevis($id_devis,$idNextcloud){
        $this->guardDocument('devis', (int)$id_devis, (int)$idNextcloud);
        $lastproduit = $this->searchMaxIdProduit($idNextcloud);
        $lastproduit = $lastproduit[0]['id'];
        $lastinsertProduitDevis = $this->lastinsertProduitDevis($id_devis, $idNextcloud) + 1;

        $query = $this->db->getQueryBuilder();
        $query->insert('gestion_produit_devis')
            ->values([
                'devis_id' => $query->createNamedParameter($id_devis),
                'id_configuration' => $query->createNamedParameter($idNextcloud),
                'produit_id' => $query->createNamedParameter($lastproduit),
                'quantite' => $query->createNamedParameter(1),
                'discount' => $query->createNamedParameter(0),
                'order' => $query->createNamedParameter($lastinsertProduitDevis),
            ])
            ->executeStatement();
        $this->recordHistory((int)$idNextcloud, 'create', 'produit_devis', $this->db->lastInsertId('*PREFIX*gestion_produit_devis'));
        return $this->lastinsertProduitDevis($id_devis, $idNextcloud);
    }

    public function searchMaxIdProduit($idNextcloud){
        $sqlSearchMax = "SELECT MIN(id) as id FROM ".$this->tableprefix."produit WHERE id_configuration = ?";
        return $this->execSQLNoJsonReturn($sqlSearchMax, array($idNextcloud));
    }

    private function mutateGestion_update($table, $column, $data, $id, $id_configuration) {
        if (in_array($column, self::EDITABLE[$table] ?? [], true)) {
            // The list statuses are internal tracking fields and do not appear in documents.
            if (($table === 'devis' && $column === 'mentions') || ($table === 'facture' && $column === 'status_paiement')) {
                $row = $this->requireRecord($table, (int)$id, (int)$id_configuration);
            } else {
                $row = $this->guardDocument($table, (int)$id, (int)$id_configuration);
            }
            if ($table === 'facture' && $column === 'date') {
                if (!self::isInvoiceDate($data)) {
                    throw new \InvalidArgumentException($this->l->t('Enter a valid date of service.'));
                }
                // Older drafts use the service date as their issue date until the first edit.
                if ($row['issued_on'] === null && self::isInvoiceDate($row['date'])) {
                    $this->db->executeStatement(
                        'UPDATE ' . $this->tableprefix . 'facture SET issued_on = ? WHERE id = ? AND id_configuration = ? AND issued_on IS NULL',
                        [$row['date'], $id, $id_configuration]
                    );
                }
            }
            if ($column === 'quebec_tax') {
                if ($table === 'produit_devis') {
                    $row = $this->requireRecord('devis', (int)$row['devis_id'], (int)$id_configuration);
                } elseif ($table === 'produit') {
                    $row = $this->requireRecord('configuration', (int)$id_configuration, (int)$id_configuration);
                }
                if ($row['billing_mode'] !== 'canada') throw new \DomainException('Québec tax settings require Canada mode.');
                BillingMode::checkQuebecTax($data, $table !== 'devis');
            }
            if ($column === 'id_client') $this->requireRecord('client', (int)$data, (int)$id_configuration);
            if ($column === 'produit_id') $this->requireRecord('produit', (int)$data, (int)$id_configuration);
            $safeData = strip_tags(preg_replace('/<br\b[^>]*>/i', "\n", html_entity_decode($data, ENT_QUOTES, 'UTF-8')));
            $safeData = rtrim($safeData);
            $safeData = $this->normalizeColumnData($column, $safeData);
            if ($table === 'facture' && $column === 'type_paiement') {
                $quote = $this->requireRecord('devis', (int)$row['id_devis'], (int)$id_configuration);
                if ($safeData === 'interac' && $quote['billing_mode'] !== 'canada') {
                    throw new \InvalidArgumentException('Interac requires a Canadian invoice.');
                }
                $safeData = InvoicePaymentMeans::normalizeTransfer($safeData, $quote['billing_mode']);
            }

            $sql = "UPDATE " . $this->tableprefix . $table . " SET $column = ? WHERE id = ? AND id_configuration = ?";
            $this->execSQLNoData($sql, array($safeData, $id, $id_configuration));

			if ($table === 'produit' && $column === 'vat_category') {
				$this->synchronizeVatExemptionReason($safeData, $id, $id_configuration);
			}

            return true;
        }
        return false;
    }

	private function mutateUpdateProductVatExemptionReason(
		$id,
		string $code,
		$idConfiguration
	): bool {
		$reason = VatExemptionReasonCatalog::reasonFor($code);
		if ($reason === null) {
			return false;
		}

		$product = $this->execSQLNoJsonReturn(
			"SELECT vat_category FROM " . $this->tableprefix . "produit
				WHERE id = ? AND id_configuration = ?",
			[$id, $idConfiguration]
		);
		if (($product[0]['vat_category'] ?? null) !== 'E') {
			return false;
		}

		$sql = "UPDATE " . $this->tableprefix . "produit
			SET vat_exemption_reason_code = ?, vat_exemption_reason = ?
			WHERE id = ? AND id_configuration = ? AND vat_category = 'E'";

		$this->execSQLNoData(
			$sql,
			[$code, $reason, $id, $idConfiguration]
		);
		return true;
	}

	private function synchronizeVatExemptionReason(
		string $category,
		$id,
		$idConfiguration
	): void {
		if ($category === 'E') {
			$sql = "UPDATE " . $this->tableprefix . "produit
				SET vat_exemption_reason_code = ?, vat_exemption_reason = ?
				WHERE id = ? AND id_configuration = ?
					AND (
						vat_exemption_reason_code IS NULL
						OR vat_exemption_reason_code = ''
						OR vat_exemption_reason IS NULL
						OR vat_exemption_reason = ''
					)";
			$this->execSQLNoData($sql, [
				VatExemptionReasonCatalog::DEFAULT_CODE,
				VatExemptionReasonCatalog::DEFAULT_REASON,
				$id,
				$idConfiguration,
			]);
			return;
		}

		$sql = "UPDATE " . $this->tableprefix . "produit
			SET vat_exemption_reason_code = NULL, vat_exemption_reason = NULL
			WHERE id = ? AND id_configuration = ?";
		$this->execSQLNoData($sql, [$id, $idConfiguration]);
	}

    /**
     * Update a field of the configuration identified by its company ID.
     */
    private function mutateGestion_updateConfiguration($column, $data, $idConfiguration){
        if (!in_array($column, array_diff($this->whiteColumn, ['id_configuration','user_id','produit_id','id_devis','id_client','discount']), true)) {
            return false;
        }

        if ($column === 'iban' && (!$this->actor || $this->requireRecord('configuration', (int)$idConfiguration, (int)$idConfiguration)['id_nextcloud'] !== $this->actor)) {
            throw new \DomainException($this->l->t('Only the company owner can change the IBAN.'), 403);
        }
        $this->freezeLegacyIssuers((int)$idConfiguration);
        $safeData = $this->normalizeColumnData($column, htmlspecialchars(rtrim($data), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        $sql = "UPDATE ".$this->tableprefix."configuration SET $column = ? WHERE id = ?";
        $this->execSQLNoData($sql, array($safeData, $idConfiguration));
        return true;
    }

    private static function isInvoiceDate($value): bool {
        return is_string($value)
            && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts)
            && checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]);
    }

    private function normalizeColumnData($column, $data){
		if ($column === 'vat_category') {
			$category = strtoupper(trim($data));
			return in_array($category, ['S', 'E', 'Z', 'O', 'AE', 'G', 'K'], true) ? $category : 'S';
		}

        if ($column === 'discount') return CommercialMath::discount($data);
        if (in_array($column, ['price_decimals','quantity_decimals'], true)) {
            if (!ctype_digit((string)$data) || (int)$data > 6) throw new \InvalidArgumentException('Precision must be between 0 and 6.');
            return (int)$data;
        }
        if (in_array($column, ['quantite','prix_unitaire','vat'], true) && (!is_numeric($data) || !is_finite((float)$data) || (float)$data < 0 || ($column === 'vat' && (float)$data > 100))) throw new \InvalidArgumentException('Invalid numeric value.');
        if ($column === 'zip_code') {
            return mb_substr($data, 0, 20);
        }

        if ($column === 'country_code') {
            return mb_substr($data, 0, 5);
        }

        if (in_array($column, ['logo_height', 'logo_header_height', 'logo_footer_height'], true)) {
            if (!ctype_digit((string)$data) || (int)$data > 600) throw new \InvalidArgumentException('Logo maximum height must be between 0 and 600.');
            return (int)$data;
        }

        if (in_array($column, ['logo_width', 'logo_header_width', 'logo_footer_width'], true)) {
            return max(40, min(600, (int)$data));
        }

        return $data;
    }

    private function mutateGestion_duplicate($table, $id, $CurrentCompany, ?string $targetMode){
        if(in_array($table, ['client','produit','devis'], true)){
            $sql = "SELECT * FROM ".$this->tableprefix.$table." WHERE id = ? AND id_configuration = ?";
            $res = $this->execSQLNoJsonReturn($sql, array($id, $CurrentCompany));

            $sql = "INSERT INTO ".$this->tableprefix.$table." (";
            $sql2 = " VALUES (";
            foreach($res[0] as $key => $value){
                if($key != "id"){
                    $sql .= $key.",";
                    $sql2 .= "?,";
                }
            }

            $sql = rtrim($sql, ",");
            $sql2 = rtrim($sql2, ",");
            $sql .= ")".$sql2.")";

            unset($res[0]['id']);
            if ($table === 'devis') {
                $res[0]['issuer_snapshot'] = null;
                $res[0]['sender_snapshot'] = null;
                $res[0]['logo_snapshot'] = null;
                $res[0]['template_snapshot'] = null;
                if ($targetMode !== null) {
                    $company = $this->requireRecord('configuration', (int)$CurrentCompany, (int)$CurrentCompany);
                    BillingMode::check($targetMode);
                    if ($company['billing_mode'] !== $targetMode) throw new \DomainException('The company mode changed.');
                    $res[0]['billing_mode'] = $targetMode;
                    if (!CompanyTaxes::supported($targetMode)) $res[0]['custom_tax_ids'] = null;
                    $res[0]['quebec_tax'] = $company['quebec_tax'];
                }
            }
            if (isset($res[0]['locked'])) $res[0]['locked'] = 0;
            $res[0]['user_id'] = $this->lastinsertid($table, $CurrentCompany) + 1;


            $createdId = $this->execSQLNoData($sql, array_values($res[0]));

            if($table == "devis"){
                $sql = "SELECT * FROM ".$this->tableprefix."produit_devis WHERE devis_id = ? AND id_configuration = ?";
                $res_produit_devis = $this->execSQLNoJsonReturn($sql, array($id, $CurrentCompany));

                $id_devis = $createdId;

                foreach ($res_produit_devis as $line) {
                    unset($line['id'], $line['tax_snapshot'], $line['custom_tax_snapshot']);
                    if ($targetMode !== null) $line['quebec_tax'] = 'inherit';
                    $line['devis_id'] = $id_devis;
                    $q = $this->db->getQueryBuilder();
                    $q->insert('gestion_produit_devis');
                    foreach ($line as $field => $value) $q->setValue($field, $q->createNamedParameter($value));
                    $q->executeStatement();
                    $this->recordHistory((int)$CurrentCompany, 'create', 'produit_devis', $this->db->lastInsertId('*PREFIX*gestion_produit_devis'));
                }
            }

            return true;
        }
        return false;
    }

    private function mutateGestion_drop($id, $value, $CurrentCompany){
        $produits_devis_current = $this->selectProductQuoteRows([
            'id' => $id,
            'id_configuration' => $CurrentCompany,
        ]);

        $this->guardDocument('produit_devis', (int)$id, (int)$CurrentCompany);
        if (empty($produits_devis_current)) {
            return;
        }

        if($value == "down"){
            $devis_id = $produits_devis_current[0]['devis_id'];
            $order = $produits_devis_current[0]['order'] + 1;
        }else{
            $devis_id = $produits_devis_current[0]['devis_id'];
            $order = $produits_devis_current[0]['order'] - 1;
        }

        $produits_devis_next = $this->selectProductQuoteRows([
            'devis_id' => $devis_id,
            'order' => $order,
            'id_configuration' => $CurrentCompany,
        ]);

        if(!empty($produits_devis_next)){
            $this->updateProductQuoteOrder($id, $CurrentCompany, $order);
            $this->updateProductQuoteOrder(
                $produits_devis_next[0]['id'],
                $CurrentCompany,
                $produits_devis_current[0]['order']
            );
        }
    }

    private function mutateReorderProductQuoteRows(int $devisId, array $ids, $currentCompany): void {
        $this->guardDocument('devis', $devisId, (int)$currentCompany);
        $rows = $this->selectProductQuoteRows(['devis_id' => $devisId, 'id_configuration' => $currentCompany]);
        $currentIds = array_map('intval', array_column($rows, 'id'));
        $requestedIds = array_map('intval', $ids);
        $sortedCurrent = $currentIds;
        $sortedRequested = $requestedIds;
        sort($sortedCurrent);
        sort($sortedRequested);

        if (count($requestedIds) !== count(array_unique($requestedIds)) || $sortedCurrent !== $sortedRequested) {
            throw new \InvalidArgumentException('The product order does not match this quote.');
        }

        $this->db->beginTransaction();
        try {
            foreach ($requestedIds as $position => $id) {
                $this->updateProductQuoteOrder($id, $currentCompany, $position + 1);
            }
            $this->recordHistory((int)$currentCompany, 'reorder', 'devis', $devisId, ['order' => $requestedIds]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function mutateGestion_delete($table, $id, $CurrentCompany){
        $this->guardDeletion($table, (int)$id, (int)$CurrentCompany);
        if ($table === 'facture') $this->db->executeStatement('DELETE FROM *PREFIX*gestion_bank_link WHERE id_configuration=? AND invoice=?', [$CurrentCompany, $id]);
        if ($table === 'devis') {
            foreach ($this->selectProductQuoteRows(['devis_id' => $id, 'id_configuration' => $CurrentCompany]) as $line) $this->gestion_delete('produit_devis', $line['id'], $CurrentCompany);
        }
        if(in_array($table, $this->whiteTable, true)){
            $sql = "DELETE FROM ".$this->tableprefix.$table." WHERE id = ? AND id_configuration = ?";
            $this->execSQLNoData($sql, array($id, $CurrentCompany));
            return true;
        }
        return false;
    }

    public function bankInvoiceChoices(int $company, string $search, int $page): array {
        if ($page < 1 || $page > 100000 || mb_strlen($search) > 160) throw new \InvalidArgumentException();
        $q = $this->db->getQueryBuilder();
        $q->select('f.id', 'f.num', 'c.entreprise', 'c.nom', 'c.prenom')->from('gestion_facture', 'f')
            ->leftJoin('f', 'gestion_devis', 'd', 'f.id_devis = d.id AND f.id_configuration = d.id_configuration')
            ->leftJoin('d', 'gestion_client', 'c', 'd.id_client = c.id AND d.id_configuration = c.id_configuration')
            ->where($q->expr()->eq('f.id_configuration', $q->createNamedParameter($company)))
            ->orderBy('f.id','DESC')->setFirstResult(($page-1)*25)->setMaxResults(26);
        if ($search !== '') {
            $matches = [];
            $pattern = '%' . $this->db->escapeLikeParameter($search) . '%';
            foreach (['f.num', 'c.entreprise', 'c.nom', 'c.prenom'] as $field) {
                $matches[] = $q->expr()->iLike($field, $q->createNamedParameter($pattern));
            }
            $q->andWhere($q->expr()->orX(...$matches));
        }
        $rows = $this->fetchAll($q);
        $items = [];
        foreach (array_slice($rows, 0, 25) as $row) {
            $items[] = ['id'=>(int)$row['id'], 'number'=>StoredText::decode((string)$row['num']),
                'customer'=>StoredText::decode($row['entreprise'] ?: trim($row['prenom'] . ' ' . $row['nom']))];
        }
        return ['items'=>$items,'next'=>count($rows)>25 ? $page+1 : null];
    }

    public function bankMatchCandidates(int $company, string $from, string $to): array {
        return $this->execSQLNoJsonReturn(
            'SELECT f.id, f.num, f.id_devis, f.locked, f.issuer_snapshot, c.entreprise, c.nom, c.prenom
            FROM *PREFIX*gestion_facture f
            JOIN *PREFIX*gestion_devis d ON d.id = f.id_devis AND d.id_configuration = f.id_configuration
            LEFT JOIN *PREFIX*gestion_client c ON c.id = d.id_client AND c.id_configuration = d.id_configuration
            WHERE f.id_configuration = ? AND f.locked = 1 AND d.billing_mode = ?
                AND COALESCE(f.issued_on, f.date) BETWEEN ? AND ?
                AND NOT EXISTS (SELECT 1 FROM *PREFIX*gestion_bank_link b
                    WHERE b.id_configuration = f.id_configuration AND b.invoice = f.id)
            ORDER BY COALESCE(f.issued_on, f.date) DESC, f.id DESC LIMIT 50',
            [$company, 'france', $from, $to]
        );
    }

    /** Only links for the selected organization and bank account are visible. */
    public function bankLinks(int $company, string $scope, array $movements): array {
        if (!$movements) return [];
        $slots = implode(',', array_fill(0, count($movements), '?'));
        $rows = $this->execSQLNoJsonReturn("SELECT b.movement, f.id, f.num FROM *PREFIX*gestion_bank_link b
            JOIN *PREFIX*gestion_facture f ON b.invoice=f.id AND b.id_configuration=f.id_configuration
            WHERE b.id_configuration=? AND b.scope_hash=? AND b.movement IN ($slots)", [$company, $scope, ...$movements]);
        foreach ($rows as &$row) $row['num'] = StoredText::decode((string)$row['num']);
        return array_column($rows, null, 'movement');
    }

    public function changeBankLink(int $company, string $login, string $account, string $movement, int $invoice, int $expected): void {
        $this->companyMutation($company, function () use ($company, $login, $account, $movement, $invoice, $expected) {
            $owner = $this->requireRecord('configuration', $company, $company);
            $config = json_decode((string)($owner['einvoice_provider_config'] ?? ''), true);
            if (!$this->actor || $owner['id_nextcloud'] !== $this->actor || $owner['billing_mode'] !== 'france'
                || $owner['einvoice_provider'] !== 'qonto' || ($config['login'] ?? '') !== $login || ($config['bank_read'] ?? false) !== true) {
                throw new \DomainException('Bank account access denied.');
            }
            if ($invoice < 0 || $expected < 0) throw new \InvalidArgumentException();
            if ($invoice) $this->requireRecord('facture', $invoice, $company);
            $scope = QontoApi::accountScope($login, $account);
            $existing = (int)($this->bankLinks($company, $scope, [$movement])[$movement]['id'] ?? 0);
            if ($existing === $invoice) return;
            if ($existing !== $expected) throw new \DomainException('The invoice link changed. Refresh the transaction.', 409);
            $key = [$company, $scope, $movement];
            if ($existing) $this->db->executeStatement('DELETE FROM *PREFIX*gestion_bank_link WHERE id_configuration=? AND scope_hash=? AND movement=?', $key);
            if ($invoice) $this->db->executeStatement('INSERT INTO *PREFIX*gestion_bank_link (id_configuration,scope_hash,movement,invoice) VALUES (?,?,?,?)', [...$key,$invoice]);
        });
    }

    public function setBillingMode(int $company, string $owner, string $mode, string $tax): void {
        BillingMode::check($mode);
        BillingMode::checkQuebecTax($tax, false);
        $this->companyMutation($company, function () use ($company, $owner, $mode, $tax): void {
            $row = $this->requireRecord('configuration', $company, $company);
            if ($owner === '' || $row['id_nextcloud'] !== $owner) throw new \DomainException('Only the company owner can change billing mode.');
            $this->db->executeStatement('UPDATE ' . $this->tableprefix . 'configuration SET billing_mode = ?, quebec_tax = ? WHERE id = ?',
                [$mode, $mode === 'canada' ? $tax : $row['quebec_tax'], $company]);
            $this->recordHistory($company, 'update', 'configuration', $company, ['billing_mode' => $mode]);
        });
    }

    public function createCompany($idNextcloud, string $mode = 'global'){
        BillingMode::check($mode);
        $sql = "INSERT INTO ".$this->tableprefix."configuration (entreprise, nom, prenom, legal_one, legal_two, mail, telephone, adresse, path, id_nextcloud,mentions_default,tva_default,devise,facture_prefixe, vat_number, city_name, zip_code, billing_mode, format, changelog) VALUES (?, ?, ?, ?, ?, ?, ?, ?, '', ?, ?, '0',?,?,?,?,?,?,?,30200);";
        $format = $mode === 'canada'
            ? (str_starts_with((string)$this->l->getLanguageCode(), 'fr') ? 'fr-CA' : 'en-CA') : 'en-EN';
        $id = $this->execSQLNoData($sql, [
            '', '', '', '', '', '', '', '', $idNextcloud, '',
            $mode === 'canada' ? 'CAD' : $this->l->t('EUR'), $this->l->t('INVOICE'), '', '', '', $mode, $format,
        ]);
        return $id;
    }

    public function deleteCompany($idCompany, $idNextcloud) {
        return $this->companyMutation((int)$idCompany, fn () => $this->deleteCompanyData($idCompany, $idNextcloud));
    }

    private function deleteCompanyData($idCompany, $idNextcloud){
        $owner = $this->execSQLNoJsonReturn('SELECT id_nextcloud FROM ' . $this->tableprefix . 'configuration WHERE id = ?', [$idCompany]);
        if (!is_string($idNextcloud) || $idNextcloud === '' || ($owner[0]['id_nextcloud'] ?? null) !== $idNextcloud) {
            return false;
        }
        if ($this->execSQLNoJsonReturn('SELECT id FROM ' . $this->tableprefix . 'facture WHERE id_configuration = ? AND locked = 1', [$idCompany])) {
            throw new \DomainException('A company with locked documents cannot be deleted.');
        }
        $deleted = $this->db->executeStatement('DELETE FROM ' . $this->tableprefix . 'configuration WHERE id = ? AND id_nextcloud = ?', [$idCompany, $idNextcloud]);
        if ($deleted !== 1) {
            return false;
        }
        foreach (['logo_archive', 'bank_link', 'produit_devis', 'facture', 'devis', 'produit', 'client', 'conf_share', 'history'] as $table) {
            $this->db->executeStatement('DELETE FROM ' . $this->tableprefix . $table . ' WHERE id_configuration = ?', [$idCompany]);
        }
        return true;
    }

    public function isConfig($idConfiguration,$idNextcloud){
        $changelog = 30200;

        if (empty($idConfiguration)) {
            return false;
        }

        $sql = "SELECT changelog as res FROM ".$this->tableprefix."configuration WHERE id = ? AND (id_nextcloud = ? OR id in (SELECT id_configuration FROM ".$this->tableprefix."conf_share WHERE id_nextcloud = ?))";
        $configuration = json_decode($this->execSQL($sql, array($idConfiguration, $idNextcloud, $idNextcloud)));

        if (empty($configuration)) {
            return false;
        }

        $res = (int)$configuration[0]->res;
        if($res < $changelog){
            $this->gestion_updateConfiguration("changelog", $changelog, $idConfiguration);
            return false;
        }

        return true;
    }

    public function getCompanyCounts(int $company): array {
        $sql = 'SELECT (SELECT COUNT(*) FROM *PREFIX*gestion_client WHERE id_configuration = ?) AS client,
                       (SELECT COUNT(*) FROM *PREFIX*gestion_devis WHERE id_configuration = ?) AS devis,
                       (SELECT COUNT(*) FROM *PREFIX*gestion_facture WHERE id_configuration = ?) AS facture,
                       (SELECT COUNT(*) FROM *PREFIX*gestion_produit WHERE id_configuration = ?) AS produit';
        return $this->execSQLNoJsonReturn($sql, [$company, $company, $company, $company])[0];
    }

    public function getAnnualTurnoverPerMonthNoVat($id_configuration){
        $query = $this->db->getQueryBuilder();
        $query->select('f.date_paiement', 'p.prix_unitaire', 'pd.quantite', 'pd.discount')
            ->from('gestion_facture', 'f')
            ->innerJoin('f', 'gestion_produit_devis', 'pd', $query->expr()->eq('f.id_devis', 'pd.devis_id'))
            ->innerJoin('pd', 'gestion_produit', 'p', $query->expr()->eq('pd.produit_id', 'p.id'))
            ->where($query->expr()->eq('f.id_configuration', $query->createNamedParameter($id_configuration)))
            ->andWhere($query->expr()->eq('pd.id_configuration', 'f.id_configuration'))
            ->andWhere($query->expr()->eq('p.id_configuration', 'f.id_configuration'));

        $totals = [];
        $result = $query->executeQuery();
        try {
            while (($row = $result->fetchAssociative()) !== false) {
                $date = new \DateTimeImmutable((string)$row['date_paiement']);
                $key = $date->format('Y-m');
                $totals[$key] ??= ['y' => $date->format('Y'), 'm' => $date->format('n'), 'total' => 0.0];
                $totals[$key]['total'] += CommercialMath::lineTotal((object)$row);
            }
        } finally {
            $result->closeCursor();
        }

        krsort($totals);
        return $this->rowsToJson(array_values($totals));
    }

    public function lastinsertid($table,$idNextcloud){
        $sql = "SELECT max(user_id) as last_insert_id FROM " . $this->tableprefix . $table . " WHERE " . $this->tableprefix . $table .".id_configuration = ?;";
        $res = $this->execSQLNoJsonReturn($sql,array($idNextcloud));
        return $res[0]['last_insert_id'];
    }

    public function lastinsertProduitDevis($id_devis,$idNextcloud){
        $query = $this->db->getQueryBuilder();
        $query->selectAlias($query->func()->max('pd.order'), 'last_insert_id')
            ->from('gestion_produit_devis', 'pd')
            ->where($query->expr()->eq('pd.id_configuration', $query->createNamedParameter($idNextcloud)))
            ->andWhere($query->expr()->eq('pd.devis_id', $query->createNamedParameter($id_devis)));
        $res = $this->fetchAll($query);
        return $res[0]['last_insert_id'];
    }

    public function exportBackup(string $owner): array {
        $this->db->beginTransaction();
        try {
            foreach ($this->getCompaniesOwner($owner) as $company) {
                // Retry snapshots deferred during upgrade before exporting the company's locked documents.
                $this->freezeLegacyCompanyLogos((int)$company['id'], $owner);
            }
            $result = $this->exportBackupSnapshot($owner);
            $this->db->commit();
            return $result;
        } catch (\Throwable $e) { $this->db->rollBack(); throw $e; }
    }

    private function exportBackupSnapshot(string $owner): array {
        $tables = [];
        $companies = $this->getCompaniesOwner($owner);
        foreach (BackupFormat::TABLES as $table) {
            $tables[$table] = [];
            foreach ($companies as $company) {
                $column = $table === 'configuration' ? 'id' : 'id_configuration';
                $rows = $this->execSQLNoJsonReturn('SELECT * FROM ' . $this->tableprefix . $table . " WHERE $column = ?", [$company['id']]);
                if ($table === 'facture') {
                    $tracking = array_column($this->execSQLNoJsonReturn('SELECT invoice, account_hash, marker FROM *PREFIX*gestion_qonto_delivery WHERE company = ?', [$company['id']]), null, 'invoice');
                    foreach ($rows as &$invoice) {
                        $record = $tracking[$invoice['id']] ?? null;
                        if ($record && $record['account_hash'] !== '') {
                            $invoice['qonto_tracking'] = $record['account_hash'] . ':' . $record['marker'];
                        }
                    }
                    unset($invoice);
                }
                foreach ($rows as &$row) foreach (array_keys($row) as $key) {
                    if (preg_match('/secret|token|password|einvoice_provider_config/i', $key)) unset($row[$key]);
                }
                unset($row);
                $tables[$table] = array_merge($tables[$table], $rows);
            }
        }
        return ['format' => 'gestion-backup', 'version' => 1, 'created_at' => gmdate(DATE_ATOM), 'tables' => $tables];
    }

    public function restoreBackup(array $tables, string $owner): array {
        $maps = [];
        $schema = $this->db->createSchema();
        $this->db->beginTransaction();
        try {
            foreach (BackupFormat::TABLES as $table) {
                $columns = array_keys($schema->getTable($this->config->getSystemValue('dbtableprefix', 'oc_') . 'gestion_' . $table)->getColumns());
                foreach ($tables[$table] as $source) {
                    $row = array_intersect_key($source, array_flip($columns));
                    $oldId = $row['id'];
                    unset($row['id']);
                    foreach ($row as $field => $value) {
                        if (preg_match('/secret|token|password|einvoice_provider_config/i', $field)) { unset($row[$field]); continue; }
                        if ($table === 'configuration' && in_array($field, ['quote_template_layout', 'invoice_template_layout'], true)) {
                            $type = str_starts_with($field, 'quote_') ? 'quote' : 'invoice';
                            try {
                                $row[$field] = json_encode(DocumentTemplatePolicy::normalizeLayout($type, (string)$value), JSON_THROW_ON_ERROR);
                            } catch (\InvalidArgumentException | \JsonException) {
                                $row[$field] = json_encode(DocumentTemplatePolicy::defaultLayout($type), JSON_THROW_ON_ERROR);
                            }
                        } elseif ($table === 'configuration' && in_array($field, ['quote_template_css', 'invoice_template_css'], true)) {
                            try {
                                $row[$field] = DocumentTemplatePolicy::sanitizeCss((string)$value);
                            } catch (\InvalidArgumentException) {
                                $row[$field] = '';
                            }
                        } elseif ($table === 'configuration' && $field === 'sender_profiles') {
                            $row[$field] = json_encode(SenderProfile::decode($value), JSON_THROW_ON_ERROR);
                        } elseif (in_array($field, ['tax_catalog', 'custom_tax_ids', 'custom_tax_snapshot'], true)) {
                            // BackupFormat validated these JSON fields. Preserve tax names verbatim.
                            continue;
                        } elseif ($field === 'sender_snapshot' && $value !== null) {
                            $row[$field] = json_encode(SenderProfile::decodeSnapshot($value), JSON_THROW_ON_ERROR);
                        } elseif ($field === 'template_snapshot' && $value !== null) {
                            $settings = DocumentTemplatePolicy::readSnapshot($table === 'devis' ? 'quote' : 'invoice', $value);
                            $row[$field] = json_encode($settings, JSON_THROW_ON_ERROR);
                        } elseif ($field === 'issuer_snapshot' && $value !== null) {
                            $snapshot = json_decode($value, true, 32, JSON_THROW_ON_ERROR);
                            $snapshot = array_intersect_key($snapshot, array_flip(self::ISSUER_FIELDS));
                            foreach ($snapshot as $item) if (!is_scalar($item) && $item !== null) throw new \InvalidArgumentException('Invalid issuer snapshot.');
                            $row[$field] = json_encode($snapshot, JSON_THROW_ON_ERROR);
                        } elseif (is_string($value)) {
                            $row[$field] = strip_tags(html_entity_decode($value, ENT_QUOTES, 'UTF-8'));
                        }
                    }
                    if ($table === 'configuration') {
                        $row['id_nextcloud'] = $owner;
                        if (!isset($row['billing_mode']) || $row['billing_mode'] === 'legacy') {
                            $row['billing_mode'] = 'france';
                        }
                        $row['einvoice_provider'] = '';
                        $row['einvoice_provider_config'] = '';
                        $row['entreprise'] = mb_substr(($row['entreprise'] ?? '') . ' (restored)', 0, 250);
                    } else {
                        $row['id_configuration'] = $maps['configuration'][$source['id_configuration']];
                        foreach (['id_client' => 'client', 'id_devis' => 'devis', 'devis_id' => 'devis', 'produit_id' => 'produit'] as $field => $target) {
                            if (isset($row[$field]) && (int)$row[$field] !== 0) $row[$field] = $maps[$target][$row[$field]];
                        }
                    }
                    $q = $this->db->getQueryBuilder();
                    $q->insert('gestion_' . $table);
                    foreach ($row as $field => $value) $q->setValue($field, $q->createNamedParameter($value));
                    $q->executeStatement();
                    $maps[$table][$oldId] = $this->db->lastInsertId('*PREFIX*gestion_' . $table);
                    if ($table === 'facture' && !empty($row['locked'])) {
                        $quote = $this->requireRecord('devis', (int)$row['id_devis'], (int)$row['id_configuration']);
                        if ($quote['billing_mode'] === 'france') {
                            // Portable archives carry a reconciliation hint, never permission to send.
                            $known = preg_match('/^([a-f0-9]{64}):([a-f0-9]{32})$/D', (string)($source['qonto_tracking'] ?? ''), $match);
                            $this->db->executeStatement('INSERT INTO *PREFIX*gestion_qonto_delivery (company, invoice, account_hash, marker, accepted) VALUES (?, ?, ?, ?, ?)',
                                [$row['id_configuration'], $maps[$table][$oldId], $known ? $match[1] : '', $known ? $match[2] : '', $known ? QontoDelivery::SEND_UNCERTAIN : QontoDelivery::RESTORED_UNTRACKED]);
                        }
                    }
                }
            }
            foreach ($maps['configuration'] ?? [] as $id) $this->recordHistory($id, 'restore', 'configuration', $id, ['source' => 'JSON backup']);
            $this->db->commit();
        } catch (\Throwable $e) { $this->db->rollBack(); throw $e; }
        return array_values($maps['configuration'] ?? []);
    }

    public function history(int $company, int $before = 0): array {
        $q = $this->db->getQueryBuilder();
        $q->select('*')->from('gestion_history')->where($q->expr()->eq('id_configuration', $q->createNamedParameter($company)))->orderBy('id', 'DESC')->setMaxResults(200);
        if ($before > 0) $q->andWhere($q->expr()->lt('id', $q->createNamedParameter($before)));
        return $this->fetchAll($q);
    }

    public function recordHistory(int $company, string $action, string $entity, int $id, array $changes = []): void {
        $q = $this->db->getQueryBuilder();
        $q->insert('gestion_history');
        foreach (['id_configuration' => $company, 'actor' => $this->actor ?? 'system', 'occurred_at' => gmdate(DATE_ATOM), 'action' => $action, 'entity' => $entity, 'entity_id' => $id, 'changes' => json_encode($changes, JSON_THROW_ON_ERROR)] as $key => $value) $q->setValue($key, $q->createNamedParameter($value));
        $q->executeStatement();
    }

    public function requireRecord(string $table, int $id, int $company): array {
        if (!in_array($table, $this->whiteTable, true)) throw new \InvalidArgumentException('Unknown record type.');
        $field = $table === 'configuration' ? 'id' : 'id_configuration';
        $rows = $this->execSQLNoJsonReturn('SELECT * FROM ' . $this->tableprefix . $table . " WHERE id = ? AND $field = ?", [$id, $company]);
        if (!$rows) throw new \InvalidArgumentException('Record not found in this company.');
        return $rows[0];
    }

    private function mutateLockDocument(string $table, int $id, int $company): void {
        if ($table !== 'facture') throw new \InvalidArgumentException('Only invoices can be finalized. A quote is locked by its finalized invoices.');
        $this->db->beginTransaction();
        try {
            $row = $this->requireRecord($table, $id, $company);
            $quote = $this->requireRecord('devis', (int)$row['id_devis'], $company);
            if (CompanyTaxes::supported($quote['billing_mode']) && !(int)$row['locked']) {
                $lines = json_decode($this->getListProduit($quote['id'], $company), true, 512, JSON_THROW_ON_ERROR);
                foreach ($lines as $line) {
                    if ($line['header']) continue;
                    $this->db->executeStatement('UPDATE ' . $this->tableprefix . 'produit_devis SET custom_tax_snapshot = ? WHERE id = ? AND id_configuration = ? AND custom_tax_snapshot IS NULL',
                        [json_encode($line['custom_taxes'], JSON_THROW_ON_ERROR), $line['pdid'], $company]);
                    if (!isset($line['tax_detail'])) continue;
                    $this->db->executeStatement('UPDATE ' . $this->tableprefix . 'produit_devis SET tax_snapshot = ? WHERE id = ? AND id_configuration = ? AND tax_snapshot IS NULL',
                        [json_encode($line['tax_detail'], JSON_THROW_ON_ERROR), $line['pdid'], $company]);
                }
            }
            $configuration = $this->requireRecord('configuration', $company, $company);
            $issuer = $this->issuerSnapshot($configuration);
            $companyLogoDigest = null;
            $profiles = null;
            foreach (['facture' => $row, 'devis' => $quote] as $document => $record) {
                $profileId = $record['sender_profile'] ?? $quote['sender_profile'] ?? '';
                $captureProfile = $profileId !== '' && !isset($record['sender_snapshot']);
                if (!$captureProfile && isset($record['logo_snapshot'], $record['template_snapshot'], $record['issuer_snapshot'])) continue;
                $sender = $record['sender_snapshot'] ?? null;
                if ($captureProfile) {
                    $profiles ??= SenderProfile::decode($configuration['sender_profiles']);
                    $sender = json_encode($profiles[$profileId], JSON_THROW_ON_ERROR);
                }
                $logoDigest = $record['logo_snapshot'] ?? null;
                if ($logoDigest === null) {
                    $profile = $sender === null ? [] : SenderProfile::decodeSnapshot($sender);
                    $logoDigest = !empty($profile['logo']) || !empty($profile['hide_company_logos'])
                        ? '' : ($companyLogoDigest ??= $this->archiveCompanyLogos($company, $configuration['id_nextcloud']));
                }
                $settings = DocumentTemplatePolicy::companySettings($document === 'devis' ? 'quote' : 'invoice', $configuration);
                $this->db->executeStatement('UPDATE ' . $this->tableprefix . $document .
                    ' SET logo_snapshot = COALESCE(logo_snapshot, ?), template_snapshot = COALESCE(template_snapshot, ?),
                    issuer_snapshot = COALESCE(issuer_snapshot, ?), sender_snapshot = COALESCE(sender_snapshot, ?)
                    WHERE id = ? AND id_configuration = ?',
                    [$logoDigest, json_encode($settings, JSON_THROW_ON_ERROR), $issuer, $sender, $record['id'], $company]);
            }
            if ((int)$row['locked'] === 0) {
                $paymentMeans = (string)$row['type_paiement'];
                $normalized = InvoicePaymentMeans::normalizeTransfer($paymentMeans, $quote['billing_mode']);
                if ($normalized !== $paymentMeans) {
                    $this->execSQLNoData(
                        'UPDATE ' . $this->tableprefix . 'facture SET type_paiement = ? WHERE id = ? AND id_configuration = ?',
                        [$normalized, $id, $company]
                    );
                }
                $this->execSQLNoData('UPDATE ' . $this->tableprefix . 'facture SET locked = 1 WHERE id = ? AND id_configuration = ?', [$id, $company]);
            }
            if (empty($quote['locked'])) {
                $this->execSQLNoData('UPDATE ' . $this->tableprefix . 'devis SET locked = 1 WHERE id = ? AND id_configuration = ?', [(int)$quote['id'], $company]);
            }
            $this->db->commit();
        } catch (\Throwable $e) { $this->db->rollBack(); throw $e; }
    }

    private function issuerSnapshot(array $row): string {
        return json_encode(array_intersect_key($row, array_flip(self::ISSUER_FIELDS)), JSON_THROW_ON_ERROR);
    }

    private const ISSUER_FIELDS = ['entreprise', 'nom', 'prenom', 'legal_one', 'legal_two', 'mail', 'telephone',
        'adresse', 'zip_code', 'city_name', 'country_code', 'pays', 'vat_number', 'iban', 'mentions_default',
        'devise', 'format', 'price_decimals', 'quantity_decimals', 'logo_width', 'logo_height',
        'logo_header_width', 'logo_header_height', 'logo_footer_width', 'logo_footer_height'];

    // Older invoices have no snapshot. Preserve the previous values before the first company edit.
    private function freezeLegacyIssuers(int $company): void {
        $issuer = $this->issuerSnapshot($this->requireRecord('configuration', $company, $company));
        $invoices = $this->tableprefix . 'facture';
        $this->db->executeStatement('UPDATE ' . $invoices . ' SET issuer_snapshot = ? WHERE id_configuration = ? AND locked = 1 AND issuer_snapshot IS NULL', [$issuer, $company]);
        $this->db->executeStatement('UPDATE ' . $this->tableprefix . 'devis SET issuer_snapshot = ? WHERE id_configuration = ? AND issuer_snapshot IS NULL AND id IN (SELECT id_devis FROM ' . $invoices . ' WHERE id_configuration = ? AND locked = 1)', [$issuer, $company, $company]);
    }

    private function guardDocument(string $table, int $id, int $company): array {
        $row = $this->requireRecord($table, $id, $company);
        if ($table === 'facture' && ($row['locked'] ?? 0) == 1) throw new \DomainException('This document is locked. Duplicate the quote to make changes.');
        $quote = null;
        if ($table === 'produit_devis') $quote = (int)$row['devis_id'];
        if ($table === 'devis') $quote = $id;
        if ($quote !== null) {
            $this->requireRecord('devis', $quote, $company);
            if ($this->isQuoteLocked($quote, $company)) throw new \DomainException('The quote belongs to a locked document.');
        }
        if (in_array($table, ['produit','client'], true)) {
            $join = $table === 'produit' ? ' INNER JOIN ' . $this->tableprefix . 'produit_devis pd ON pd.devis_id = d.id AND pd.id_configuration = d.id_configuration' : '';
            $condition = $table === 'produit' ? 'pd.produit_id' : 'd.id_client';
            $sql = 'SELECT d.id FROM ' . $this->tableprefix . 'devis d' . $join . ' WHERE ' . $condition . ' = ? AND d.id_configuration = ? AND EXISTS (SELECT f.id FROM ' . $this->tableprefix . 'facture f WHERE f.id_devis = d.id AND f.id_configuration = d.id_configuration AND f.locked = 1)';
            if ($this->execSQLNoJsonReturn($sql, [$id,$company])) throw new \DomainException('This record is used by a locked document. Duplicate it before editing.');
        }
        return $row;
    }

    private function guardDeletion(string $table, int $id, int $company): void {
        if (!isset(self::EDITABLE[$table])) throw new \InvalidArgumentException('Invalid deletion target.');
        $this->guardDocument($table, $id, $company);
        $relations = ['produit' => ['produit_devis','produit_id'], 'client' => ['devis','id_client'], 'devis' => ['facture','id_devis']];
        if (isset($relations[$table])) {
            [$target, $field] = $relations[$table];
            if ($this->execSQLNoJsonReturn('SELECT id FROM ' . $this->tableprefix . $target . " WHERE $field = ? AND id_configuration = ?", [$id,$company])) throw new \DomainException('This record is still referenced by another document.');
        }
    }

    private function companyMutation(int $company, callable $operation) {
        $this->db->beginTransaction();
        try {
            $this->db->executeStatement('UPDATE ' . $this->tableprefix . 'configuration SET id = id WHERE id = ?', [$company]);
            $result = $operation();
            $this->db->commit();
            return $result;
        } catch (\Throwable $e) { $this->db->rollBack(); throw $e; }
    }

    public function gestion_update($table, $column, $data, $id, $id_configuration) { return $this->companyMutation((int)$id_configuration, fn () => $this->mutateGestion_update($table, $column, $data, $id, $id_configuration)); }
    public function gestion_updateConfiguration($column, $data, $idConfiguration) { return $this->companyMutation((int)$idConfiguration, fn () => $this->mutateGestion_updateConfiguration($column, $data, $idConfiguration)); }
    public function gestion_delete($table, $id, $CurrentCompany) { return $this->companyMutation((int)$CurrentCompany, fn () => $this->mutateGestion_delete($table, $id, $CurrentCompany)); }
    public function gestion_duplicate($table, $id, $CurrentCompany, ?string $targetMode = null) { return $this->companyMutation((int)$CurrentCompany, fn () => $this->mutateGestion_duplicate($table, $id, $CurrentCompany, $targetMode)); }
    public function gestion_drop($id, $value, $CurrentCompany) { return $this->companyMutation((int)$CurrentCompany, fn () => $this->mutateGestion_drop($id, $value, $CurrentCompany)); }
    public function reorderProductQuoteRows(int $devisId, array $ids, $currentCompany): void { $this->companyMutation((int)$currentCompany, function () use ($devisId, $ids, $currentCompany) { $this->mutateReorderProductQuoteRows($devisId, $ids, $currentCompany); }); }
    public function insertProduitDevis($id_devis,$idNextcloud) { return $this->companyMutation((int)$idNextcloud, fn () => $this->mutateInsertProduitDevis($id_devis, $idNextcloud)); }
    public function updateProductVatExemptionReason(
		$id,
		string $code,
		$idConfiguration
	) : bool { return $this->companyMutation((int)$idConfiguration, fn () => $this->mutateUpdateProductVatExemptionReason($id, $code, $idConfiguration)); }
    public function lockDocument(string $table, int $id, int $company): void { $this->companyMutation((int)$company, function () use ($table, $id, $company) { $this->mutateLockDocument($table, $id, $company); }); }
    public function insertFacture($idNextcloud, int $devisId, $datePaiement = null): array { return $this->companyMutation((int)$idNextcloud, fn () => $this->mutateInsertFacture($idNextcloud, $devisId, $datePaiement)); }
    private function execSQL($sql, $conditions){
        return $this->rowsToJson($this->execSQLNoJsonReturn($sql, $conditions));
    }

    private function execSQLNoData($sql, $conditions){
        $this->db->beginTransaction();
        try {
            $previous = null;
            if (preg_match('/^UPDATE \*PREFIX\*gestion_(\w+) SET (\w+) = \? WHERE id = \?/', $sql, $edit)) {
                $rows = $this->execSQLNoJsonReturn('SELECT * FROM ' . $this->tableprefix . $edit[1] . ' WHERE id = ?', [$conditions[1]]);
                $previous = $rows[0][$edit[2]] ?? null;
            }
            $this->db->executeStatement($sql, $conditions);
            $insertedId = 0;
            if (preg_match('/^(INSERT INTO|UPDATE|DELETE FROM) \*PREFIX\*gestion_(client|devis|facture|produit|produit_devis|configuration)\b/', $sql, $m)) {
                $company = 0; $id = 0;
                if ($m[1] === 'INSERT INTO') {
                    $id = $this->db->lastInsertId('*PREFIX*gestion_' . $m[2]);
                    $insertedId = $id;
                    $rows = $this->execSQLNoJsonReturn('SELECT * FROM ' . $this->tableprefix . $m[2] . ' WHERE id = ?', [$id]);
                    $company = (int)($m[2] === 'configuration' ? $id : ($rows[0]['id_configuration'] ?? 0));
                } else {
                    $company = (int)end($conditions);
                    $id = $m[2] === 'configuration' ? $company : (int)($conditions[count($conditions)-2] ?? 0);
                }
                if ($company > 0) $this->recordHistory($company, $m[1] === 'INSERT INTO' ? 'create' : ($m[1] === 'UPDATE' ? 'update' : 'delete'), $m[2], $id, ['field' => preg_match('/SET (\w+) =/', $sql, $field) ? $field[1] : null, 'before' => $previous, 'after' => $m[1] === 'UPDATE' ? ($conditions[0] ?? null) : null]);
            }
            $this->db->commit();
            return $insertedId;
        } catch (\Throwable $e) { $this->db->rollBack(); throw $e; }
    }

    private function execSQLNoJsonReturn($sql, $conditions){
        $result = $this->db->executeQuery($sql, $conditions);
        $rows = $result->fetchAll();
        $result->closeCursor();
        return $rows;
    }

    private function fetchAll($query): array {
        $result = $query->executeQuery();
        $rows = $result->fetchAll();
        $result->closeCursor();
        return $rows;
    }

    private function rowsToJson(array $rows): string {
        foreach ($rows as &$row) {
            foreach (['nom', 'prenom', 'entreprise', 'adresse', 'city_name', 'legal_one', 'num', 'dnum',
                'reference', 'description', 'comment', 'delay', 'mentions', 'status_paiement'] as $field) {
                if (isset($row[$field]) && is_string($row[$field])) {
                    $row[$field] = StoredText::recoverLetters($row[$field]);
                }
            }
        }
        return json_encode($rows);
    }

    private function selectProductQuoteRows(array $conditions): array {
        $query = $this->db->getQueryBuilder();
        $query->select('*')->from('gestion_produit_devis');
        foreach ($conditions as $column => $value) {
            $query->andWhere(
                $query->expr()->eq($column, $query->createNamedParameter($value))
            );
        }
        return $this->fetchAll($query);
    }

    private function updateProductQuoteOrder($id, $idConfiguration, $order): void {
        $query = $this->db->getQueryBuilder();
        $query->update('gestion_produit_devis')
            ->set('order', $query->createNamedParameter($order))
            ->where($query->expr()->eq('id', $query->createNamedParameter($id)))
            ->andWhere($query->expr()->eq(
                'id_configuration',
                $query->createNamedParameter($idConfiguration)
            ))
            ->executeStatement();
    }
}
