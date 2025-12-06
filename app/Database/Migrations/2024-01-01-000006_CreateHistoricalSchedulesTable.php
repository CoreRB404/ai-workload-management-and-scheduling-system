<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateHistoricalSchedulesTable extends Migration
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
            'teacher_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'subject_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'section_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'room_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'day_of_week' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
            ],
            'start_time' => [
                'type' => 'TIME',
            ],
            'end_time' => [
                'type' => 'TIME',
            ],
            'semester' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
            ],
            'school_year' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
            ],
            'performance_rating' => [
                'type' => 'DECIMAL',
                'constraint' => '3,2',
                'null' => true,
                'comment' => 'Rating 0-5 for schedule effectiveness',
            ],
            'conflicts_count' => [
                'type' => 'INT',
                'constraint' => 5,
                'default' => 0,
            ],
            'notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('teacher_id', 'teachers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('subject_id', 'subjects', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('section_id', 'sections', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('room_id', 'rooms', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('historical_schedules');
    }

    public function down()
    {
        $this->forge->dropTable('historical_schedules');
    }
}
