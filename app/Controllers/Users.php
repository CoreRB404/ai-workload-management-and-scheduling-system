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
            // Log incoming create attempt for debugging (no user id yet)
            log_message('info', 'Users::create POST received');
            $postData = $this->request->getPost();
            $safePost = $postData;
            if (isset($safePost['password'])) $safePost['password'] = '***';
            log_message('info', 'Users::create POST data: ' . json_encode($safePost));

            // Also write a small debug file to WRITEPATH so we can confirm POST arrived
            try {
                $dbg = WRITEPATH . 'debug_user_edit.json';
                $d = [ 'time' => date('c'), 'action' => 'create', 'post' => $safePost ];
                file_put_contents($dbg, json_encode($d, JSON_PRETTY_PRINT));
            } catch (\Throwable $e) {
                log_message('error', 'Users::create failed writing debug file: ' . $e->getMessage());
            }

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

        // Detailed request logging to help diagnose why browser POSTs are not reaching the update
        try {
            $dbgPath = WRITEPATH . 'debug_user_edit.json';
            $entry = [
                'time' => date('c'),
                'method' => $this->request->getMethod(),
                'uri' => (string)$this->request->getUri(),
                'headers' => [],
                'cookies' => $_COOKIE ?? [],
                'post' => $this->request->getPost(),
                'rawBody' => $this->request->getBody()
            ];

            // Collect headers
            try {
                foreach ($this->request->getHeaders() as $name => $header) {
                    $entry['headers'][$name] = $header->getValue();
                }
            } catch (\Throwable $h) {
                // Fallback: grab some common header lines
                $entry['headers']['X-Requested-With'] = $this->request->getHeaderLine('X-Requested-With');
                $entry['headers']['Referer'] = $this->request->getHeaderLine('Referer');
                $entry['headers']['User-Agent'] = $this->request->getHeaderLine('User-Agent');
            }

            // Append rather than overwrite to keep history
            $history = [];
            if (is_file($dbgPath)) {
                $raw = @file_get_contents($dbgPath);
                $history = $raw ? json_decode($raw, true) : [];
                if (!is_array($history)) $history = [];
            }
            $history[] = $entry;
            @file_put_contents($dbgPath, json_encode($history, JSON_PRETTY_PRINT));
        } catch (\Throwable $e) {
            log_message('error', 'Users::edit debug write failed: ' . $e->getMessage());
        }

        helper('form');

        $userModel = new UserModel();
        $user = $userModel->find($id);
        if (!$user) {
            try {
                $dbgPath = WRITEPATH . 'debug_user_edit.json';
                $history = is_file($dbgPath) ? (json_decode(@file_get_contents($dbgPath), true) ?: []) : [];
                $history[] = ['time' => date('c'), 'stage' => 'user_not_found', 'id' => $id];
                @file_put_contents($dbgPath, json_encode($history, JSON_PRETTY_PRINT));
            } catch (\Throwable $e) { log_message('error', 'Users::update debug write failed: ' . $e->getMessage()); }
            try { @file_put_contents(WRITEPATH . 'debug_user_edit.json', json_encode([['time'=>date('c'),'stage'=>'return_user_not_found','id'=>$id]], JSON_PRETTY_PRINT), FILE_APPEND); } catch (\Throwable $e) {}
            return redirect()->to('/users')->with('error', 'User not found');
        }

        // Backwards-compat: accept POSTs to this edit page and forward to update() so
        // simple forms that post to users/edit/{id} still work.
        if (strtolower($this->request->getMethod()) === 'post') {
            return $this->update($id);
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

    /**
     * Update a user (POST).
     */
    public function update($id)
    {
        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }

        // Debug: record incoming update requests to help reproduce client behavior
        try {
            $dbgPath = WRITEPATH . 'debug_user_edit.json';
            $entry = [
                'time' => date('c'),
                'stage' => 'update',
                'method' => $this->request->getMethod(),
                'uri' => (string)$this->request->getUri(),
                'headers' => [],
                'cookies' => $_COOKIE ?? [],
                'post' => $this->request->getPost(),
                'rawBody' => $this->request->getBody()
            ];
            try {
                foreach ($this->request->getHeaders() as $name => $header) {
                    $entry['headers'][$name] = $header->getValue();
                }
            } catch (\Throwable $h) {
                $entry['headers']['X-Requested-With'] = $this->request->getHeaderLine('X-Requested-With');
                $entry['headers']['Referer'] = $this->request->getHeaderLine('Referer');
                $entry['headers']['User-Agent'] = $this->request->getHeaderLine('User-Agent');
            }

            $history = [];
            if (is_file($dbgPath)) {
                $raw = @file_get_contents($dbgPath);
                $history = $raw ? json_decode($raw, true) : [];
                if (!is_array($history)) $history = [];
            }
            $history[] = $entry;
            @file_put_contents($dbgPath, json_encode($history, JSON_PRETTY_PRINT));
        } catch (\Throwable $e) {
            log_message('error', 'Users::update debug write failed: ' . $e->getMessage());
        }

        helper('form');
        $userModel = new UserModel();
        $user = $userModel->find($id);
        if (!$user) {
            return redirect()->to('/users')->with('error', 'User not found');
        }

        if (strtolower($this->request->getMethod()) !== 'post') {
            try {
                $dbgPath = WRITEPATH . 'debug_user_edit.json';
                $history = is_file($dbgPath) ? (json_decode(@file_get_contents($dbgPath), true) ?: []) : [];
                $history[] = ['time' => date('c'), 'stage' => 'not_post', 'method' => $this->request->getMethod(), 'id' => $id];
                @file_put_contents($dbgPath, json_encode($history, JSON_PRETTY_PRINT));
            } catch (\Throwable $e) { log_message('error', 'Users::update debug write failed: ' . $e->getMessage()); }
            try { @file_put_contents(WRITEPATH . 'debug_user_edit.json', json_encode([['time'=>date('c'),'stage'=>'return_not_post','method'=>$this->request->getMethod(),'id'=>$id]], JSON_PRETTY_PRINT), FILE_APPEND); } catch (\Throwable $e) {}
            return redirect()->to('/users/edit/' . $id);
        }

        $email = $this->request->getPost('email');
        $role = $this->request->getPost('role');
        try {
            $dbgPath = WRITEPATH . 'debug_user_edit.json';
            $history = is_file($dbgPath) ? (json_decode(@file_get_contents($dbgPath), true) ?: []) : [];
            $history[] = ['time' => date('c'), 'stage' => 'post_values', 'email' => $email, 'role' => $role, 'id' => $id];
            @file_put_contents($dbgPath, json_encode($history, JSON_PRETTY_PRINT));
        } catch (\Throwable $e) { log_message('error', 'Users::update debug write failed: ' . $e->getMessage()); }

        $update = [
            'email' => $email,
            'role' => $role,
        ];

        $password = $this->request->getPost('password');
        if (!empty($password)) {
            $update['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        // Ensure email is not already used by another user
        // Debug: record pre-check
        try {
            $dbgPath = WRITEPATH . 'debug_user_edit.json';
            $history = is_file($dbgPath) ? (json_decode(@file_get_contents($dbgPath), true) ?: []) : [];
            $history[] = ['time' => date('c'), 'stage' => 'before_existing_check', 'email' => $email, 'id' => $id];
            @file_put_contents($dbgPath, json_encode($history, JSON_PRETTY_PRINT));
        } catch (\Throwable $e) { log_message('error', 'Users::update debug write failed: ' . $e->getMessage()); }

        $existing = $userModel->where('email', $email)->where('id !=', $id)->first();
        if ($existing) {
            try {
                $dbgPath = WRITEPATH . 'debug_user_edit.json';
                $history = is_file($dbgPath) ? (json_decode(@file_get_contents($dbgPath), true) ?: []) : [];
                $history[] = ['time' => date('c'), 'stage' => 'existing_found', 'existing_id' => $existing['id'] ?? null, 'email' => $email];
                @file_put_contents($dbgPath, json_encode($history, JSON_PRETTY_PRINT));
            } catch (\Throwable $e) { log_message('error', 'Users::update debug write failed: ' . $e->getMessage()); }
            try { @file_put_contents(WRITEPATH . 'debug_user_edit.json', json_encode([['time'=>date('c'),'stage'=>'return_existing_email','existing_id'=>$existing['id'] ?? null,'email'=>$email]], JSON_PRETTY_PRINT), FILE_APPEND); } catch (\Throwable $e) {}
            return redirect()->back()->withInput()->with('error', 'The email address is already in use by another account.');
        }
        if ($existing) {
            return redirect()->back()->withInput()->with('error', 'The email address is already in use by another account.');
        }

            try {
                // Record intention to update
                try {
                    $dbgPath = WRITEPATH . 'debug_user_edit.json';
                    $history = is_file($dbgPath) ? (json_decode(@file_get_contents($dbgPath), true) ?: []) : [];
                    $history[] = ['time' => date('c'), 'stage' => 'before_update_call', 'id' => $id, 'update' => $update];
                    @file_put_contents($dbgPath, json_encode($history, JSON_PRETTY_PRINT));
                } catch (\Throwable $e) { log_message('error', 'Users::update debug write failed: ' . $e->getMessage()); }

                // Use direct DB builder update to avoid any model-level surprises during web requests.
                $db = \Config\Database::connect();
                $builder = $db->table($userModel->table ?? 'users');
                $ok = $builder->where('id', $id)->update($update);
                $dbError = $db->error();

                // Consider update successful unless DB reports an error (affectedRows may be 0 when nothing changed)
                $res = ($ok !== false && (empty($dbError) || $dbError['code'] == 0));

                try {
                    $dbgPath = WRITEPATH . 'debug_user_edit.json';
                    $history = is_file($dbgPath) ? (json_decode(@file_get_contents($dbgPath), true) ?: []) : [];
                    $history[] = ['time' => date('c'), 'stage' => 'after_update_call', 'id' => $id, 'db_ok' => $ok, 'db_error' => $dbError];
                    @file_put_contents($dbgPath, json_encode($history, JSON_PRETTY_PRINT));
                } catch (\Throwable $e) { log_message('error', 'Users::update debug write failed: ' . $e->getMessage()); }

                // Final update result (success/failure) record
                try {
                    $dbgPath = WRITEPATH . 'debug_user_edit.json';
                    $entry = ['time' => date('c'), 'stage' => 'update_result', 'id' => $id, 'update' => $update, 'db_ok' => $ok, 'db_error' => $dbError];
                    $history = is_file($dbgPath) ? (json_decode(@file_get_contents($dbgPath), true) ?: []) : [];
                    $history[] = $entry;
                    @file_put_contents($dbgPath, json_encode($history, JSON_PRETTY_PRINT));
                } catch (\Throwable $e) { log_message('error', 'Users::update debug_result write failed: ' . $e->getMessage()); }

            } catch (\Exception $e) {
                log_message('error', 'Users::update exception: ' . $e->getMessage());
                try { @file_put_contents(WRITEPATH . 'debug_user_edit.json', json_encode([['time'=>date('c'),'stage'=>'return_exception','message'=>$e->getMessage(),'id'=>$id]], JSON_PRETTY_PRINT), FILE_APPEND); } catch (\Throwable $e) {}
                return redirect()->back()->withInput()->with('error', 'Failed to update user: database error');
            }

        // Debug: record result of update attempt (success/failure and errors)
        try {
            $dbgPath = WRITEPATH . 'debug_user_edit.json';
            $entry = [
                'time' => date('c'),
                'stage' => 'update_result',
                'id' => $id,
                'update_data' => $update,
                'result' => $res,
                'model_errors' => $userModel->errors()
            ];
            $history = [];
            if (is_file($dbgPath)) {
                $raw = @file_get_contents($dbgPath);
                $history = $raw ? json_decode($raw, true) : [];
                if (!is_array($history)) $history = [];
            }
            $history[] = $entry;
            @file_put_contents($dbgPath, json_encode($history, JSON_PRETTY_PRINT));
        } catch (\Throwable $e) {
            log_message('error', 'Users::update debug_result write failed: ' . $e->getMessage());
        }

        if ($res === false) {
            $modelErrors = $userModel->errors();
            if (!empty($modelErrors)) {
                log_message('error', 'Users::update model errors: ' . json_encode($modelErrors));
                if ($this->request->getPost('dev_debug') === '1' || $this->request->getHeaderLine('Accept') === 'application/json') {
                    return $this->response->setJSON(['success' => false, 'errors' => $modelErrors]);
                }
                    try { @file_put_contents(WRITEPATH . 'debug_user_edit.json', json_encode([['time'=>date('c'),'stage'=>'return_model_errors','errors'=>$modelErrors,'id'=>$id]], JSON_PRETTY_PRINT), FILE_APPEND); } catch (\Throwable $e) {}
                    return redirect()->back()->withInput()->with('errors', $modelErrors);
            }

            try {
                $db = \Config\Database::connect();
                $error = $db->error();
                log_message('error', 'Users::update update failed: ' . json_encode($error));
            } catch (\Exception $ex) {
                log_message('error', 'Users::update error while fetching DB error: ' . $ex->getMessage());
            }

            try { @file_put_contents(WRITEPATH . 'debug_user_edit.json', json_encode([['time'=>date('c'),'stage'=>'return_db_error','id'=>$id,'db_error'=>$error ?? null]], JSON_PRETTY_PRINT), FILE_APPEND); } catch (\Throwable $e) {}
            return redirect()->back()->withInput()->with('error', 'Failed to update user.');
        }

        if ($this->request->getPost('dev_debug') === '1' || $this->request->getHeaderLine('Accept') === 'application/json') {
            return $this->response->setJSON(['success' => true, 'id' => $id]);
        }

        // After a successful user update, attempt to sync the teacher's email when applicable
        try {
            if (!empty($email)) {
                $syncResult = $userModel->syncTeacherEmail($id, $email);
                if (!$syncResult) {
                    // Teacher email update not applied due to conflict; inform admin
                    try { @file_put_contents(WRITEPATH . 'debug_user_edit.json', json_encode([['time'=>date('c'),'stage'=>'sync_conflict','id'=>$id,'email'=>$email]], JSON_PRETTY_PRINT), FILE_APPEND); } catch (\Throwable $e) {}
                    return redirect()->to('/users')->with('warning', 'User updated, but teacher email was not changed because it conflicts with another teacher record.');
                } else {
                    try { @file_put_contents(WRITEPATH . 'debug_user_edit.json', json_encode([['time'=>date('c'),'stage'=>'sync_success','id'=>$id,'email'=>$email]], JSON_PRETTY_PRINT), FILE_APPEND); } catch (\Throwable $e) {}
                }
            }
        } catch (\Throwable $e) {
            // Log and continue; don't prevent user update success
            log_message('error', 'Users::update syncTeacherEmail exception: ' . $e->getMessage());
        }

        try { @file_put_contents(WRITEPATH . 'debug_user_edit.json', json_encode([['time'=>date('c'),'stage'=>'return_success','id'=>$id]], JSON_PRETTY_PRINT), FILE_APPEND); } catch (\Throwable $e) {}
        return redirect()->to('/users')->with('success', 'User updated');
    }

    
}
