<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCustomerImportJobs extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'job_id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'employee_id' => ['type' => 'INT'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'pending'],
            'payload' => ['type' => 'LONGTEXT', 'null' => true],
            'row_count' => ['type' => 'INT', 'unsigned' => true],
            'claim_token' => ['type' => 'CHAR', 'constraint' => 32, 'null' => true],
            'lease_until' => ['type' => 'DATETIME', 'null' => true],
            'attempts' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'created_at' => ['type' => 'DATETIME'],
            'finished_at' => ['type' => 'DATETIME', 'null' => true],
            'error' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true]
        ]);
        $this->forge->addPrimaryKey('job_id');
        $this->forge->addKey(['status', 'lease_until', 'job_id']);
        $this->forge->addKey(['employee_id', 'job_id']);
        $this->forge->createTable('customer_import_jobs', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('customer_import_jobs', true);
    }
}
