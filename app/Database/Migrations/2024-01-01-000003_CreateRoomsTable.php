<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRoomsTable extends Migration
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
            'room_number' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
                'unique' => true,
            ],
            'building' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
            ],
            'capacity' => [
                'type' => 'INT',
                'constraint' => 5,
            ],
            'room_type' => [
                'type' => 'ENUM',
                'constraint' => ['lecture', 'laboratory', 'mixed'],
                'default' => 'lecture',
            ],
            'facilities' => [
                'type' => 'TEXT',
                'null' => true,
                'comment' => 'JSON array of facilities',
            ],
            'status' => [
                'type' => 'ENUM',
                'constraint' => ['available', 'maintenance', 'unavailable'],
                'default' => 'available',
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
        $this->forge->createTable('rooms');
    }

    public function down()
    {
        $this->forge->dropTable('rooms');
    }
}
