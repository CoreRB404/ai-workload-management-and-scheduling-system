<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run()
    {
        $password = password_hash('ChangeMe123!', PASSWORD_DEFAULT);

        $data = [
            [
                'email' => 'admin@example.com',
                'password_hash' => $password,
                'role' => 'admin',
            ],
        ];

        $this->db->table('users')->insertBatch($data);
    }
}
