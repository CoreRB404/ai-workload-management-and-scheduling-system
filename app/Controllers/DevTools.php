<?php

namespace App\Controllers;

class DevTools extends BaseController
{
    public function dbStatus()
    {
        // Only allow access on local/dev environment
        if (ENVIRONMENT !== 'development' && ENVIRONMENT !== 'testing') {
            return redirect()->to('/');
        }

        $db = \Config\Database::connect();

        $result = [];
        try {
            $result['database'] = $db->database ?? null;
            $result['tables'] = $db->listTables();

            if (in_array('users', $result['tables'])) {
                $fields = $db->getFieldData('users');
                $cols = [];
                foreach ($fields as $f) {
                    $cols[] = [
                        'name' => $f->name,
                        'type' => $f->type,
                        'max_length' => $f->max_length,
                        'primary_key' => $f->primary_key ?? 0,
                    ];
                }
                $result['users_table'] = $cols;
                try {
                    $result['users_count'] = $db->table('users')->countAllResults();
                } catch (\Exception $e) {
                    $result['users_count_error'] = $e->getMessage();
                }
            } else {
                $result['users_table'] = null;
            }
        } catch (\Exception $e) {
            $result['error'] = $e->getMessage();
        }

        header('Content-Type: application/json');
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit;
    }

    public function testInsertUser()
    {
        if (ENVIRONMENT !== 'development' && ENVIRONMENT !== 'testing') {
            return redirect()->to('/');
        }

        $db = \Config\Database::connect();
        $timestamp = time();
        $email = "devtest+{$timestamp}@example.com";

        try {
            $data = [
                'email' => $email,
                'password_hash' => password_hash('DevTest123!', PASSWORD_DEFAULT),
                'role' => 'admin',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            $builder = $db->table('users');
            $ok = $builder->insert($data);
            $insertId = $db->insertID();

            $result = ['success' => true, 'email' => $email, 'insertId' => $insertId, 'ok' => $ok];
        } catch (\Exception $e) {
            $result = ['success' => false, 'error' => $e->getMessage()];
        }

        header('Content-Type: application/json');
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Simulate the same validation and insert flow as Users::create but without session checks.
     * Use query params: email, password, role. Returns JSON with errors or success.
     */
    public function simulateCreate()
    {
        if (ENVIRONMENT !== 'development' && ENVIRONMENT !== 'testing') {
            return redirect()->to('/');
        }

        $email = $this->request->getGet('email') ?? $this->request->getPost('email');
        $password = $this->request->getGet('password') ?? $this->request->getPost('password');
        $role = $this->request->getGet('role') ?? $this->request->getPost('role');

        $response = [];

        // Basic validation
        $errors = [];
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email';
        }
        if (empty($password) || strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters';
        }
        $validRoles = ['admin','teacher','dean','program_chair'];
        if (empty($role) || !in_array($role, $validRoles)) {
            $errors[] = 'Invalid role';
        }

        // Check email uniqueness so simulateCreate matches Users::create behavior
        try {
            $db = \Config\Database::connect();
            $existing = $db->table('users')->where('email', $email)->get()->getRowArray();
            if ($existing) {
                $errors[] = 'Email already exists';
            }
        } catch (\Exception $e) {
            // Ignore DB lookup errors here; insertion will report if necessary
        }

        if (!empty($errors)) {
            $response['success'] = false;
            $response['errors'] = $errors;
            header('Content-Type: application/json');
            echo json_encode($response, JSON_PRETTY_PRINT);
            exit;
        }

        $db = \Config\Database::connect();
        try {
            $ok = $db->table('users')->insert([
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role' => $role,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $response['success'] = true;
            $response['insertId'] = $db->insertID();
        } catch (\Exception $e) {
            $response['success'] = false;
            $response['error'] = $e->getMessage();
        }

        header('Content-Type: application/json');
        echo json_encode($response, JSON_PRETTY_PRINT);
        exit;
    }
}
