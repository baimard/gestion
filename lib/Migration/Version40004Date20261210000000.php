<?php

declare(strict_types=1);

namespace OCA\Gestion\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version40004Date20261210000000 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();
        $table = $schema->getTable('gestion_qonto_delivery');
        $table->addColumn('payment_link_id', 'string', ['length' => 36, 'notnull' => false]);
        $table->addColumn('payment_link_pending', 'integer', ['default' => 0]);
        return $schema;
    }
}
