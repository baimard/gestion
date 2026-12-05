<?php
namespace OCA\Gestion\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version40000Date20261205000000 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();
        if ($schema->hasTable('gestion_qonto_delivery')) return null;
        $table = $schema->createTable('gestion_qonto_delivery');
        $table->addColumn('company', 'integer');
        $table->addColumn('invoice', 'integer');
        $table->addColumn('account_hash', 'string', ['length' => 64]);
        $table->addColumn('marker', 'string', ['length' => 32]);
        $table->addColumn('remote_id', 'string', ['length' => 36, 'notnull' => false]);
        $table->addColumn('accepted', 'integer', ['default' => 0]);
        $table->setPrimaryKey(['company', 'invoice']);
        return $schema;
    }
}
