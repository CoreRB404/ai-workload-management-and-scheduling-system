<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class TeacherUserSeeder extends Seeder
{
    public function run()
    {
        $db = \Config\Database::connect();

        $teachers = $db->table('teachers')->get()->getResultArray();

        $created = 0;
        $skipped = 0;

        foreach ($teachers as $t) {
            $email = isset($t['email']) ? trim($t['email']) : '';
            if (empty($email)) {
                $skipped++;
                continue;
            }

            $exists = $db->table('users')->where('email', $email)->get()->getRowArray();
            if ($exists) {
                $skipped++;
                continue;
            }

            $password = password_hash('ChangeMe123!', PASSWORD_DEFAULT);
            $db->table('users')->insert([
                'email' => $email,
                'password_hash' => $password,
                'role' => 'teacher',
                'teacher_id' => $t['id'] ?? null,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $created++;
        }

        echo "Teacher user accounts created: {$created}. Skipped: {$skipped}.\n";
    }
}
