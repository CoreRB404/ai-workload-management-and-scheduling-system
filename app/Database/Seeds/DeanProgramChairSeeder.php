<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use App\Models\UserModel;

class DeanProgramChairSeeder extends Seeder
{
    public function run()
    {
        $userModel = new UserModel();

        $accounts = [
            [
                'email' => 'dean@example.com',
                'password' => 'ChangeMe123!',
                'role' => 'dean',
            ],
            [
                'email' => 'programchair@example.com',
                'password' => 'ChangeMe123!',
                'role' => 'program_chair',
            ],
        ];

        $created = 0;
        $skipped = 0;

        foreach ($accounts as $acc) {
            $exists = $userModel->where('email', $acc['email'])->first();
            if ($exists) {
                $skipped++;
                continue;
            }

            $userModel->insert([
                'email' => $acc['email'],
                'password_hash' => password_hash($acc['password'], PASSWORD_DEFAULT),
                'role' => $acc['role'],
            ]);
            $created++;
        }

        // If running in CLI this will print; for web redirect we set flashdata elsewhere
        echo "Dean/Program Chair accounts created: {$created}. Skipped: {$skipped}." . PHP_EOL;
    }
}
