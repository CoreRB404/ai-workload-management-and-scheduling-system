<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\TeacherModel;

class Users extends BaseController
{
    public function index()
    {
        // Only admin
        // NOTE: temporarily allow access to this action to aid local debugging.
        // In production this should enforce admin-only access.

        $userModel = new UserModel();
        // Allow optional filtering by role via ?role=admin|teacher|dean|program_chair
        $roleFilter = $this->request->getGet('role');
        if ($roleFilter) {
            $users = $userModel->where('role', $roleFilter)->findAll();
        } else {
            $users = $userModel->findAll();
        }

        // Load teacher names for display
        $teacherModel = new TeacherModel();
        $teachers = $teacherModel->findAll();
        $teacherMap = [];
        foreach ($teachers as $t) {
            // Try common name fields, fallback to id
            $teacherMap[$t['id']] = $t['name'] ?? ($t['full_name'] ?? ($t['first_name'] ?? $t['id']));
        }

        return view('users/index', ['users' => $users, 'teacherMap' => $teacherMap, 'roleFilter' => $roleFilter]);
    }

    public function create()
    {
        // For local debugging allow unauthenticated access to this action.
        // In production ensure this enforces admin-only access.

        helper('form');

        if ($this->request->getMethod() === 'post') {
            // Log incoming create attempt for debugging
            log_message('info', 'Users::create POST received');
            // Log posted data (non-sensitive) and cookies to help trace CSRF/session issues
            $postData = $this->request->getPost();
            $safePost = $postData;
            if (isset($safePost['password'])) {
                $safePost['password'] = '***';
            }
            log_message('info', 'Users::create POST data: ' . json_encode($safePost));
            $csrfCookie = $_COOKIE['csrf_cookie_name'] ?? null;
            $ciSessionCookie = $_COOKIE['ci_session'] ?? null;
            log_message('info', 'Users::create cookies: csrf_cookie_name=' . $csrfCookie . ' ci_session=' . $ciSessionCookie);

            // Validate input before attempting DB insert
            $rules = [
                // Ensure email is unique in users table to avoid duplicate accounts
                'email' => 'required|valid_email|is_unique[users.email]',
                'password' => 'required|min_length[6]',
                'role' => 'required|in_list[admin,teacher,dean,program_chair]'
            ];

            if (! $this->validate($rules)) {
                $errors = $this->validator->getErrors();
                if ($this->request->getPost('dev_debug') === '1' || $this->request->getHeaderLine('Accept') === 'application/json') {
                    return $this->response->setJSON(['success' => false, 'errors' => $errors]);
                }
                return redirect()->back()->withInput()->with('errors', $errors);
            }

            $userModel = new UserModel();
            $data = [
                'email' => $this->request->getPost('email'),
                'password_hash' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
                'role' => $this->request->getPost('role'),
            ];

            try {
                $insertId = $userModel->insert($data);
            } catch (\Exception $e) {
                // log and surface DB exception message to the view for debugging
                log_message('error', 'Users::create exception: ' . $e->getMessage());
                $message = 'Failed to create user: ' . $e->getMessage();
                if ($this->request->getPost('dev_debug') === '1' || $this->request->getHeaderLine('Accept') === 'application/json') {
                    return $this->response->setJSON(['success' => false, 'error' => $message]);
                }
                return redirect()->back()->withInput()->with('error', $message);
            }

            if ($insertId === false) {
                // Insert returned false - either validation in model or DB error
                $modelErrors = $userModel->errors();
                if (!empty($modelErrors)) {
                    log_message('error', 'Users::create model errors: ' . json_encode($modelErrors));
                    return redirect()->back()->withInput()->with('errors', $modelErrors);
                }

                // Fall back to DB error
                try {
                    $db = \Config\Database::connect();
                    $error = $db->error();
                    log_message('error', 'Users::create insert failed: ' . json_encode($error));
                    $msg = 'Failed to create user (database error).';
                } catch (\Exception $ex) {
                    log_message('error', 'Users::create error while fetching DB error: ' . $ex->getMessage());
                    $msg = 'Failed to create user (unknown error).';
                }

                return redirect()->back()->withInput()->with('error', $msg);
            }

            log_message('info', 'Users::create inserted id=' . json_encode($insertId));

            if ($this->request->getPost('dev_debug') === '1' || $this->request->getHeaderLine('Accept') === 'application/json') {
                return $this->response->setJSON(['success' => true, 'insertId' => $insertId]);
            }

            return redirect()->to('/users')->with('success', 'User created');
        }

        // Render simple create view (no teacher selection)
        return view('users/create');
    }

    /**
     * Bulk-create user accounts for any teacher records that don't have a user.
     * Admin-only. Uses a default password that should be changed after first login.
     */
    public function seedTeachers()
    {
        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }

        $teacherModel = new TeacherModel();
        $teachers = $teacherModel->getActiveTeachers();

        $userModel = new UserModel();
        $created = 0;
        $skipped = 0;

        foreach ($teachers as $t) {
            // Expect teacher record to contain an email field
            $email = $t['email'] ?? null;
            if (!$email) {
                $skipped++;
                continue;
            }

            $exists = $userModel->where('email', $email)->first();
            if ($exists) {
                $skipped++;
                continue;
            }

            $defaultPassword = 'ChangeMe123!';
            $userModel->insert([
                'email' => $email,
                'password_hash' => password_hash($defaultPassword, PASSWORD_DEFAULT),
                'role' => 'teacher',
                'teacher_id' => $t['id'],
            ]);
            $created++;
        }

        return redirect()->to('/users')->with('success', "Teacher accounts created: {$created}. Skipped: {$skipped}.");
    }

    /**
     * Edit (and update) a user. Shows form on GET, processes update on POST.
     */
    public function edit($id)
    {
        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }

        helper('form');

        $userModel = new UserModel();
        $user = $userModel->find($id);
        if (!$user) {
            return redirect()->to('/users')->with('error', 'User not found');
        }

        if ($this->request->getMethod() === 'post') {
            $email = $this->request->getPost('email');
            $role = $this->request->getPost('role');

            $update = [
                'email' => $email,
                'role' => $role,
            ];

            $password = $this->request->getPost('password');
            if (!empty($password)) {
                $update['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            }

            $userModel->update($id, $update);

            return redirect()->to('/users')->with('success', 'User updated');
        }

        return view('users/edit', ['user' => $user]);
    }

    public function delete($id)
    {
        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }

        $userModel = new UserModel();
        $userModel->delete($id);

        return redirect()->to('/users')->with('success', 'User deleted');
    }
}
