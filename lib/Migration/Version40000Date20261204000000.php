<?php

declare(strict_types=1);

namespace OCA\Gestion\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version40000Date20261204000000 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();
        // Keep v3 behaviour for existing records, including restored backups.
        foreach (['gestion_configuration', 'gestion_devis', 'gestion_produit', 'gestion_produit_devis'] as $name) {
            $table = $schema->getTable($name);
            $documentDefault = in_array($name, ['gestion_configuration', 'gestion_devis'], true);
            if ($documentDefault && !$table->hasColumn('billing_mode')) {
                $table->addColumn('billing_mode', 'string', ['length' => 12, 'default' => 'legacy']);
            }
            if ($name === 'gestion_produit_devis' && !$table->hasColumn('tax_snapshot')) {
                $table->addColumn('tax_snapshot', 'text', ['notnull' => false]);
            }
            if (!$table->hasColumn('quebec_tax')) {
                $table->addColumn('quebec_tax', 'string', ['length' => 12, 'default' => $documentDefault ? 'both' : 'inherit']);
            }
        }
        return $schema;
    }
}
