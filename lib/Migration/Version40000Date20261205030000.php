<?php

declare(strict_types=1);

namespace OCA\Gestion\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version40000Date20261205030000 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();
        foreach (['configuration' => 'tax_catalog', 'produit' => 'custom_tax_ids', 'devis' => 'custom_tax_ids', 'produit_devis' => 'custom_tax_snapshot'] as $name => $field) {
            $table = $schema->getTable('gestion_' . $name);
            if (!$table->hasColumn($field)) $table->addColumn($field, 'text', ['notnull' => false]);
        }
        return $schema;
    }
}
