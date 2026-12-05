<?php

namespace OCA\Gestion\Migration;

use Closure;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version40000Date20261205010000 extends SimpleMigrationStep {
    public function __construct(private IDBConnection $db) {}

    public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
        $this->db->executeStatement(
            'UPDATE *PREFIX*gestion_configuration SET einvoice_provider = ?, einvoice_provider_config = ? WHERE einvoice_provider = ?',
            ['', '', 'iopole']
        );
    }
}
