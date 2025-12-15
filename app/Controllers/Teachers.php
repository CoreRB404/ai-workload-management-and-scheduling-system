<?php

namespace App\Controllers;

use App\Models\TeacherModel;

class Teachers extends BaseController
{
    protected $teacherModel;

    public function __construct()
    {
        $this->teacherModel = new TeacherModel();
        helper('school_year');
    }

    public function index()
    {
        $data = [
            'title' => 'Teachers Management',
            'teachers' => $this->teacherModel->findAll()
        ];

        return view('teachers/index', $data);
    }

    public function create()
    {
        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }

        $data = ['title' => 'Add Teacher'];
        return view('teachers/create', $data);
    }

    public function store()
    {
        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }
        // Keep email read-only here; teacher emails are managed via linked user accounts
        $data = [
            'employee_id' => $this->request->getPost('employee_id'),
            'first_name' => $this->request->getPost('first_name'),
            'last_name' => $this->request->getPost('last_name'),
            'email' => $this->request->getPost('email'),
            'department' => $this->request->getPost('department'),
            'max_hours_per_week' => $this->request->getPost('max_hours_per_week'),
            'preferred_days' => $this->request->getPost('preferred_days'),
            'status' => $this->request->getPost('status')
        ];

        if ($this->teacherModel->insert($data)) {
            return redirect()->to(base_url('teachers'))->with('success', 'Teacher added successfully!');
        } else {
            return redirect()->back()->with('error', 'Failed to add teacher')->withInput();
        }
    }

    public function edit($id)
    {
        $teacher = $this->teacherModel->find($id);

        if (!$teacher) {
            return redirect()->to(base_url('teachers'))->with('error', 'Teacher not found');
        }

        $data = [
            'title' => 'Edit Teacher',
            'teacher' => $teacher
        ];

        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }

        // Backwards-compat: if the form POSTS to /teachers/edit/{id}, forward to update()
        if (strtolower($this->request->getMethod()) === 'post') {
            return $this->update($id);
        }

        return view('teachers/edit', $data);
    }

    public function update($id)
    {
        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }
        $teacher = $this->teacherModel->find($id);

        if (!$teacher) {
            return redirect()->to(base_url('teachers'))->with('error', 'Teacher not found');
        }

        $data = [
            'employee_id' => $this->request->getPost('employee_id'),
            'first_name' => $this->request->getPost('first_name'),
            'last_name' => $this->request->getPost('last_name'),
            'email' => $this->request->getPost('email'),
            'department' => $this->request->getPost('department'),
            'max_hours_per_week' => $this->request->getPost('max_hours_per_week'),
            'preferred_days' => $this->request->getPost('preferred_days'),
            'status' => $this->request->getPost('status')
        ];

        // Ensure unique constraints do not block updates for the same record
        $employeeId = $this->request->getPost('employee_id');

        $existingEmployee = $this->teacherModel->where('employee_id', $employeeId)->where('id !=', $id)->first();
        if ($existingEmployee) {
            return redirect()->back()->withInput()->with('error', 'Employee ID is already in use by another teacher.');
        }
        // Email is read-only and not updated from this form; changes should be made by updating the linked user account.

        // Skip model validation here since we've validated uniqueness above, but keep DB layer enforcement
        $this->teacherModel->skipValidation(true);

        if ($this->teacherModel->update($id, $data)) {
            return redirect()->to(base_url('teachers'))->with('success', 'Teacher updated successfully!');
        } else {
            return redirect()->back()->with('error', 'Failed to update teacher')->withInput();
        }
    }

    public function delete($id)
    {
        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }
        if ($this->teacherModel->delete($id)) {
            return redirect()->to('/teachers')->with('success', 'Teacher deleted successfully!');
        } else {
            return redirect()->to('/teachers')->with('error', 'Failed to delete teacher');
        }
    }

    public function schedule($id)
    {
        $teacher = $this->teacherModel->find($id);

        if (!$teacher) {
            return redirect()->to('/teachers')->with('error', 'Teacher not found');
        }

        $scheduleModel = new \App\Models\ScheduleModel();
        $semester = $this->request->getGet('semester') ?? 'First Semester';
        $schoolYear = $this->request->getGet('school_year') ?? default_school_year();

        $data = [
            'title' => 'Teacher Schedule',
            'teacher' => $teacher,
            'schedules' => $scheduleModel->getTeacherSchedule($id, $semester, $schoolYear),
            'semester' => $semester,
            'school_year' => $schoolYear
        ];

        return view('teachers/schedule', $data);
    }
}
