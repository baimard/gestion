<?php

declare(strict_types=1);

namespace OCA\Gestion\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version40002Date20261209000000 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();
        $invoice = $schema->getTable('gestion_facture');
        if (!$invoice->hasColumn('sender_profile')) {
            // NULL follows the quote, an empty string explicitly selects company defaults.
            $invoice->addColumn('sender_profile', 'string', ['notnull' => false, 'length' => 32]);
        }
        foreach (['gestion_devis', 'gestion_facture'] as $name) {
            $table = $schema->getTable($name);
            foreach (['sender_snapshot', 'template_snapshot'] as $column) {
                if (!$table->hasColumn($column)) {
                    $table->addColumn($column, 'text', ['notnull' => false, 'length' => 16777215]);
                }
            }
        }
        return $schema;
    }
}
