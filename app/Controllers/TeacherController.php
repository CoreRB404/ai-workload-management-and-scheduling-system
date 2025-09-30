<?php

namespace App\Controllers;

use App\Models\TeacherModel;
use App\Models\ScheduleModel;
use App\Models\ClassModel;

class TeacherController extends BaseController
{
    protected $teacherModel;
    protected $scheduleModel;
    protected $classModel;

    public function __construct()
    {
        $this->teacherModel = new TeacherModel();
        $this->scheduleModel = new ScheduleModel();
        $this->classModel = new ClassModel();
    }

    public function dashboard()
    {
        $authCheck = $this->requireRole('teacher');
        if ($authCheck) return $authCheck;

        $teacherId = session()->get('teacher_id');
        
        if (!$teacherId) {
            session()->setFlashdata('error', 'Teacher profile not found. Please contact administrator.');
            return redirect()->to('/auth/logout');
        }

        $data = [
            'title' => 'Teacher Dashboard',
            'showSidebar' => true,
            'teacher' => $this->teacherModel->getTeacherWithUser($teacherId),
            'schedule' => $this->scheduleModel->getTeacherSchedule($teacherId),
            'weekly_hours' => $this->scheduleModel->getTeacherWeeklyHours($teacherId),
            'upcoming_classes' => $this->getUpcomingClasses($teacherId)
        ];

        return view('teacher/dashboard', $data);
    }

    public function schedule()
    {
        $authCheck = $this->requireRole('teacher');
        if ($authCheck) return $authCheck;

        $teacherId = session()->get('teacher_id');
        
        $data = [
            'title' => 'My Schedule',
            'showSidebar' => true,
            'schedule' => $this->scheduleModel->getTeacherSchedule($teacherId),
            'teacher' => $this->teacherModel->getTeacherWithUser($teacherId)
        ];

        return view('teacher/schedule', $data);
    }

    public function profile()
    {
        $authCheck = $this->requireRole('teacher');
        if ($authCheck) return $authCheck;

        $teacherId = session()->get('teacher_id');

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'specialization' => 'permit_empty|max_length[100]',
                'max_hours_per_week' => 'permit_empty|integer|greater_than[0]|less_than[50]',
                'availability' => 'permit_empty'
            ];

            if (!$this->validate($rules)) {
                $data = [
                    'title' => 'My Profile',
                    'showSidebar' => true,
                    'teacher' => $this->teacherModel->getTeacherWithUser($teacherId),
                    'validation' => $this->validator
                ];
                return view('teacher/profile', $data);
            }

            $updateData = [
                'specialization' => $this->request->getPost('specialization'),
                'max_hours_per_week' => $this->request->getPost('max_hours_per_week'),
                'availability' => $this->request->getPost('availability')
            ];

            if ($this->teacherModel->update($teacherId, $updateData)) {
                session()->setFlashdata('success', 'Profile updated successfully!');
            } else {
                session()->setFlashdata('error', 'Failed to update profile. Please try again.');
            }

            return redirect()->to('/teacher/profile');
        }

        $data = [
            'title' => 'My Profile',
            'showSidebar' => true,
            'teacher' => $this->teacherModel->getTeacherWithUser($teacherId)
        ];

        return view('teacher/profile', $data);
    }

    public function requestChange()
    {
        $authCheck = $this->requireRole('teacher');
        if ($authCheck) return $authCheck;

        // This would be implemented with a request system
        // For now, just show a form
        $data = [
            'title' => 'Request Schedule Change',
            'showSidebar' => true,
            'teacher_id' => session()->get('teacher_id')
        ];

        if ($this->request->getMethod() === 'POST') {
            // Here you would implement the logic to save schedule change requests
            session()->setFlashdata('success', 'Schedule change request submitted successfully!');
            return redirect()->to('/teacher/dashboard');
        }

        return view('teacher/request_change', $data);
    }

    public function availability()
    {
        $authCheck = $this->requireRole('teacher');
        if ($authCheck) return $authCheck;

        $teacherId = session()->get('teacher_id');

        if ($this->request->getMethod() === 'POST') {
            $availability = $this->request->getPost('availability');
            
            $updateData = ['availability' => $availability];

            if ($this->teacherModel->update($teacherId, $updateData)) {
                session()->setFlashdata('success', 'Availability updated successfully!');
            } else {
                session()->setFlashdata('error', 'Failed to update availability. Please try again.');
            }

            return redirect()->to('/teacher/availability');
        }

        $data = [
            'title' => 'Update Availability',
            'showSidebar' => true,
            'teacher' => $this->teacherModel->getTeacherWithUser($teacherId)
        ];

        return view('teacher/availability', $data);
    }

    private function getUpcomingClasses($teacherId)
    {
        // Get today's day of week
        $today = date('l'); // Monday, Tuesday, etc.
        $currentTime = date('H:i');

        $todaySchedule = $this->scheduleModel->getCompleteSchedule($teacherId, $today);
        $upcomingClasses = [];

        foreach ($todaySchedule as $schedule) {
            // Extract start time from time_slot (assuming format "HH:MM-HH:MM")
            $timeSlot = $schedule['time_slot'];
            $times = explode('-', $timeSlot);
            $startTime = $times[0] ?? '';

            if ($startTime >= $currentTime) {
                $upcomingClasses[] = $schedule;
            }
        }

        return $upcomingClasses;
    }
}