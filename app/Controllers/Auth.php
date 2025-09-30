<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\TeacherModel;

class Auth extends BaseController
{
    protected $userModel;
    protected $teacherModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->teacherModel = new TeacherModel();
        helper(['url', 'form']);
    }

    public function login()
    {
        // Always show login page, even if already logged in

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'email' => 'required|valid_email',
                'password' => 'required|min_length[6]'
            ];

            if (!$this->validate($rules)) {
                return view('auth/login', [
                    'validation' => $this->validator
                ]);
            }

            $email = $this->request->getPost('email');
            $password = $this->request->getPost('password');

            $user = $this->userModel->getUserWithRole($email);

            if ($user && $this->userModel->verifyPassword($password, $user['password'])) {
                // Set session data
                $sessionData = [
                    'user_id' => $user['user_id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'isLoggedIn' => true
                ];

                // If user is a teacher, get teacher_id
                if ($user['role'] === 'teacher') {
                    $teacher = $this->teacherModel->getTeacherByUserId($user['user_id']);
                    if ($teacher) {
                        $sessionData['teacher_id'] = $teacher['teacher_id'];
                    }
                }

                session()->set($sessionData);
                
                return $this->redirectToDashboard();
            } else {
                session()->setFlashdata('error', 'Invalid email or password');
                return view('auth/login');
            }
        }

        return view('auth/login');
    }

    public function register()
    {
        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name' => 'required|min_length[3]|max_length[100]',
                'email' => 'required|valid_email|is_unique[users.email]',
                'password' => 'required|min_length[6]',
                'confirm_password' => 'required|matches[password]',
                'role' => 'required|in_list[admin,teacher,staff]'
            ];

            if (!$this->validate($rules)) {
                return view('auth/register', [
                    'validation' => $this->validator
                ]);
            }

            $userData = [
                'name' => $this->request->getPost('name'),
                'email' => $this->request->getPost('email'),
                'password' => $this->userModel->hashPassword($this->request->getPost('password')),
                'role' => $this->request->getPost('role')
            ];

            $userId = $this->userModel->insert($userData);

            if ($userId) {
                // If role is teacher, create teacher record
                if ($userData['role'] === 'teacher') {
                    $teacherData = [
                        'user_id' => $userId,
                        'specialization' => $this->request->getPost('specialization'),
                        'max_hours_per_week' => $this->request->getPost('max_hours_per_week') ?: 20,
                        'availability' => $this->request->getPost('availability')
                    ];
                    $this->teacherModel->insert($teacherData);
                }

                session()->setFlashdata('success', 'Registration successful! Please login.');
                return redirect()->to('/auth/login');
            } else {
                session()->setFlashdata('error', 'Registration failed. Please try again.');
                return view('auth/register');
            }
        }

        return view('auth/register');
    }

    public function logout()
    {
    session()->destroy();
    return redirect()->to('/index.php/auth/login')->with('success', 'You have been logged out successfully.');
    }

    protected function redirectToDashboard()
    {
        $role = session()->get('role');
        
        switch ($role) {
            case 'admin':
                return redirect()->to('/admin/dashboard');
            case 'teacher':
                return redirect()->to('/teacher/dashboard');
            case 'staff':
                return redirect()->to('/staff/dashboard');
            default:
                return redirect()->to('/auth/login');
        }
    }

    public function checkAuth()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/auth/login');
        }
        return true;
    }

    public function checkRole($requiredRole)
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/auth/login');
        }

        $userRole = session()->get('role');
        if ($userRole !== $requiredRole && $userRole !== 'admin') {
            session()->setFlashdata('error', 'Access denied. Insufficient permissions.');
            return $this->redirectToDashboard();
        }

        return true;
    }
}