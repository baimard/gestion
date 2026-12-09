<?php

declare(strict_types=1);

namespace OCA\Gestion\Migration;

use Closure;
use OCA\Gestion\Db\Bdd;
use OCP\Files\StorageNotAvailableException;
use OCP\IDBConnection;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version40002Date20261209010000 extends SimpleMigrationStep {
    public function __construct(private IDBConnection $db, private Bdd $store) {}

    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();
        foreach (['gestion_devis', 'gestion_facture'] as $name) {
            $table = $schema->getTable($name);
            if (!$table->hasColumn('logo_snapshot')) {
                // NULL denotes a legacy document. Empty means the company had no logos.
                $table->addColumn('logo_snapshot', 'string', ['length' => 64, 'notnull' => false]);
            }
        }
        if (!$schema->hasTable('gestion_logo_archive')) {
            $table = $schema->createTable('gestion_logo_archive');
            $table->addColumn('id', 'integer', ['autoincrement' => true]);
            $table->addColumn('id_configuration', 'integer');
            $table->addColumn('digest', 'string', ['length' => 64]);
            $table->addColumn('images', 'text', ['length' => 16777215]);
            $table->setPrimaryKey(['id']);
            $table->addUniqueIndex(['id_configuration', 'digest'], 'gest_logo_archive_hash');
        }
        return $schema;
    }

    public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
        $last = 0;
        do {
            $query = $this->db->getQueryBuilder();
            $query->selectDistinct(['c.id', 'c.id_nextcloud'])->from('gestion_configuration', 'c')
                ->innerJoin('c', 'gestion_facture', 'f', $query->expr()->eq('f.id_configuration', 'c.id'))
                ->where($query->expr()->eq('f.locked', $query->createNamedParameter(1)))
                ->andWhere($query->expr()->gt('c.id', $query->createNamedParameter($last)))
                ->orderBy('c.id', 'ASC')->setMaxResults(50);
            $result = $query->executeQuery();
            $rows = $result->fetchAllAssociative();
            $result->closeCursor();
            foreach ($rows as $row) {
                $last = (int)$row['id'];
                try {
                    $this->store->freezeLegacyCompanyLogos($last, $row['id_nextcloud']);
                } catch (StorageNotAvailableException $e) {
                    $output->warning("Could not read archived company logos for company ID $last. Gestion will retry before logo changes or a portable backup.");
                }
            }
        } while (count($rows) === 50);
    }
}
