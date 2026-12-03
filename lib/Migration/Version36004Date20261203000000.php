<?php

declare(strict_types=1);

namespace OCA\Gestion\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version36004Date20261203000000 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();
        foreach (['gestion_devis', 'gestion_facture'] as $name) {
            $table = $schema->getTable($name);
            if (!$table->hasColumn('issuer_snapshot')) {
                $table->addColumn('issuer_snapshot', 'text', ['notnull' => false]);
            }
        }
        return $schema;
    }
}
