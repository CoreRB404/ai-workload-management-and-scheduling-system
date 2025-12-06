<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSubjectsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'subject_code' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'unique' => true,
            ],
            'subject_name' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
            ],
            'units' => [
                'type' => 'INT',
                'constraint' => 2,
            ],
            'hours_per_week' => [
                'type' => 'INT',
                'constraint' => 2,
            ],
            'level' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
                'comment' => 'e.g., 1st Year, 2nd Year, etc.',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('subjects');
    }

    public function down()
    {
        $this->forge->dropTable('subjects');
    }
}
