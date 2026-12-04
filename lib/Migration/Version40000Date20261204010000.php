<?php

declare(strict_types=1);

namespace OCA\Gestion\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version40000Date20261204010000 extends SimpleMigrationStep {
    public function __construct(private IDBConnection $connection) {
    }

    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();
        $schema->getTable('gestion_configuration')->getColumn('billing_mode')->setDefault('france');
        return $schema;
    }

    public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
        // V3 had no country choice. Global was the default in the first v4 nightly.
        $query = $this->connection->getQueryBuilder();
        $query->update('gestion_configuration')
            ->set('billing_mode', $query->createNamedParameter('france'))
            ->where($query->expr()->in('billing_mode', $query->createNamedParameter(['legacy', 'global'], \OCP\DB\QueryBuilder\IQueryBuilder::PARAM_STR_ARRAY)))
            ->executeStatement();
    }
}
