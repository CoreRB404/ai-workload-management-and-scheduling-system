<?php

namespace App\Controllers;

use App\Models\UserModel;

class Auth extends BaseController
{
    public function login()
    {
        helper('form');
        log_message('debug', 'Auth::login entered - CI request method: ' . $this->request->getMethod() . ' - PHP REQUEST_METHOD: ' . ($_SERVER['REQUEST_METHOD'] ?? 'n/a'));
        // Ensure at least one admin exists (auto-seed for convenience)
        try {
            $db = \Config\Database::connect();
            if (!$db->tableExists('users')) {
                // Try to create the users table via migration class to avoid manual CLI steps
                try {
                    $migration = new \App\Database\Migrations\CreateUsersTable();
                    $migration->up();
                    log_message('info', 'Auth auto-migration: created users table');
                } catch (\Throwable $e) {
                    log_message('error', 'Auth auto-migration failed: ' . $e->getMessage());
                }
            }

            $userModel = new UserModel();
            $existingAdmin = $userModel->where('role', 'admin')->first();
            if (!$existingAdmin) {
                $defaultPassword = 'ChangeMe123!';
                $newAdmin = [
                    'email' => 'admin@example.com',
                    'password_hash' => password_hash($defaultPassword, PASSWORD_DEFAULT),
                    'role' => 'admin',
                ];
                $userModel->insert($newAdmin);
                log_message('info', 'Auth auto-seed: created default admin admin@example.com');
                $this->session->setFlashdata('info', 'Default admin created: admin@example.com / ChangeMe123!');
            }
        } catch (\Throwable $e) {
            // If any DB error occurs, log it and continue so the error view doesn't crash
            log_message('error', 'Auth init admin check error: ' . $e->getMessage());
        }
        // NOTE: Do not auto-redirect logged-in users away from the login page.
        // Previously this redirected immediately to /dashboard which prevented
        // accessing the login screen without explicitly logging out. Instead,
        // if a user is already logged in and visits the login page (GET),
        // show the login view with an informational message so they can
        // choose to logout and switch accounts.
        $loggedInUserId = $this->session->get('user_id');

        if (strtolower($this->request->getMethod()) === 'post') {
            log_message('debug', 'Auth::login detected POST branch');
            $email = $this->request->getPost('email');
            $password = $this->request->getPost('password');

            // Ensure the users table exists before attempting any queries.
            try {
                $db = \Config\Database::connect();
                if (!$db->tableExists('users')) {
                    log_message('error', 'Auth::login abort - users table does not exist');
                    $msg = "Application database not initialized. Run migrations and seeders: `php spark migrate` then `php spark db:seed UserSeeder`.";
                    return view('auth/login', ['error' => $msg]);
                }
            } catch (\Throwable $e) {
                log_message('error', 'Auth::login DB check failed: ' . $e->getMessage());
                return view('auth/login', ['error' => 'Database unavailable. Check configuration and logs.']);
            }

            $userModel = new UserModel();
            try {
                $user = $userModel->findByEmail($email);
            } catch (\Throwable $e) {
                log_message('error', 'Auth::login user lookup failed: ' . $e->getMessage());
                return view('auth/login', ['error' => 'Database error during login. Check writable/logs for details.']);
            }

            // Logging for debugging login issues (no plaintext password logged)
            log_message('info', 'Auth login attempt: email=' . $email . ', user_found=' . ($user ? 'yes' : 'no'));

            $passwordMatch = $user ? password_verify($password, $user['password_hash']) : false;
            log_message('info', 'Auth login: password_match=' . ($passwordMatch ? 'yes' : 'no'));

            if ($user && $passwordMatch) {
                // Set session keys for role and email to allow role-based rendering in views
                $this->session->set('user_id', $user['id']);
                $this->session->set('user_role', $user['role'] ?? 'admin');
                $this->session->set('user_email', $user['email'] ?? null);
                // Optional teacher_id (set when seeded/created)
                if (!empty($user['teacher_id'])) {
                    $this->session->set('teacher_id', $user['teacher_id']);
                }
                log_message('info', 'Auth login: session_set for user_id=' . $user['id']);
                // Teachers should go directly to the calendar view rather than
                // the teacher-specific dashboard. Other roles continue to the
                // admin/dashboard landing.
                $role = strtolower($user['role'] ?? '');
                if ($role === 'teacher') {
                    return redirect()->to('/schedules/calendar');
                }

                return redirect()->to('/dashboard');
            }

            $errorMsg = '';
            if (!$user) {
                $errorMsg = 'No user found for that email.';
            } elseif (!$passwordMatch) {
                $errorMsg = 'Password incorrect.';
            } else {
                $errorMsg = 'Unknown login error.';
            }
            return view('auth/login', ['error' => $errorMsg]);
        }

        // GET request: if user is already logged in, show an informational
        // message on the login page rather than auto-redirecting away.
        if ($loggedInUserId) {
            $userModel = new UserModel();
            $user = $userModel->find($loggedInUserId);
            $info = 'You are currently logged in as ' . ($user['email'] ?? 'a user') . ". Use Logout to switch accounts.";
            return view('auth/login', ['info' => $info]);
        }

        return view('auth/login');
    }

    public function logout()
    {
        // Destroy the whole session to ensure user is fully logged out
        try {
            $this->session->destroy();
        } catch (\Throwable $e) {
            // Fallback: remove user_id key if destroy fails
            log_message('error', 'Auth::logout session destroy failed: ' . $e->getMessage());
            $this->session->remove('user_id');
        }

        return redirect()->to('/auth/login');
    }
}
