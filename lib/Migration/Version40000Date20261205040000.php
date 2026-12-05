<?php
namespace OCA\Gestion\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version40000Date20261205040000 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();
        if ($schema->hasTable('gestion_bank_link')) return null;
        $table = $schema->createTable('gestion_bank_link');
        $table->addColumn('id', 'integer', ['autoincrement'=>true]);
        $table->addColumn('id_configuration', 'integer');
        $table->addColumn('scope_hash', 'string', ['length'=>64]);
        $table->addColumn('movement', 'string', ['length'=>36]);
        $table->addColumn('invoice', 'integer');
        $table->setPrimaryKey(['id']);
        $table->addUniqueIndex(['id_configuration','scope_hash','movement'], 'gest_bank_movement');
        return $schema;
    }
}
