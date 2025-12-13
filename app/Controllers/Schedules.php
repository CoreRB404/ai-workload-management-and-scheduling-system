<?php

namespace App\Controllers;

use App\Models\ScheduleModel;
use App\Models\TeacherModel;
use App\Models\SubjectModel;
use App\Models\RoomModel;
use App\Models\SectionModel;
use App\Libraries\AIScheduler;

class Schedules extends BaseController
{
    protected $scheduleModel;

    public function __construct()
    {
        $this->scheduleModel = new ScheduleModel();
    }

    public function index()
    {
        $semester = $this->request->getGet('semester') ?? 'First Semester';
        $schoolYear = $this->request->getGet('school_year') ?? '2024-2025';
        $status = $this->request->getGet('status') ?? 'active';
            // Role-based: teachers see only their schedules; admin/dean/program chair see all
            $user = $this->currentUser;

            if ($user && $user['role'] === 'teacher' && $user['teacher_id']) {
                $schedules = $this->scheduleModel->getTeacherSchedule($user['teacher_id'], $semester, $schoolYear);
            } else {
                $schedules = $this->scheduleModel->getSchedulesBySemester($semester, $schoolYear, $status);
            }

            $data = [
                'title' => 'Schedules',
                'schedules' => $schedules,
                'semester' => $semester,
                'school_year' => $schoolYear,
                'status' => $status
            ];

            return view('schedules/index', $data);
    }

    public function create()
    {
        // Only admin and program chair can create schedules directly
        $user = $this->currentUser;
        if (!$user || !in_array($user['role'], ['admin', 'program_chair'])) {
            return redirect()->to('/schedules')->with('error', 'Unauthorized: insufficient permissions to create schedules.');
        }

        if ($this->request->getMethod() === 'post') {
            $data = [
                'teacher_id' => $this->request->getPost('teacher_id'),
                'subject_id' => $this->request->getPost('subject_id'),
                'section_id' => $this->request->getPost('section_id'),
                'room_id' => $this->request->getPost('room_id'),
                'day_of_week' => $this->request->getPost('day_of_week'),
                'start_time' => $this->request->getPost('start_time'),
                'end_time' => $this->request->getPost('end_time'),
                'semester' => $this->request->getPost('semester'),
                'school_year' => $this->request->getPost('school_year'),
                'status' => 'draft',
                'ai_generated' => 0
            ];

            // Check for conflicts
            $conflicts = $this->scheduleModel->checkConflicts($data);

            if (!empty($conflicts)) {
                return redirect()->back()->with('errors', $conflicts);
            }

            if ($this->scheduleModel->insert($data)) {
                return redirect()->to('/schedules')->with('success', 'Schedule created successfully!');
            } else {
                return redirect()->back()->with('errors', $this->scheduleModel->errors());
            }
        }

        $teacherModel = new TeacherModel();
        $subjectModel = new SubjectModel();
        $roomModel = new RoomModel();
        $sectionModel = new SectionModel();

        $data = [
            'title' => 'Create Schedule',
            'subjects' => $subjectModel->findAll(),
            'teachers' => $teacherModel->getActiveTeachers(),
            'rooms' => $roomModel->getAvailableRooms(),
            'sections' => $sectionModel->findAll()
        ];

        return view('schedules/create', $data);
    }

    /**
     * Schedules::request - allow teachers to request a schedule (create a draft)
     */
    public function request()
    {
        $user = $this->currentUser;
        // Only allow teachers, admin, and program chair to request schedules
        if (!$user || !in_array($user['role'], ['teacher', 'admin', 'program_chair'])) {
            return redirect()->to('/schedules')->with('error', 'Unauthorized: insufficient permissions to request schedules.');
        }
        $teacherId = $user['teacher_id'] ?? $this->request->getGet('teacher_id');

        $teacherModel = new TeacherModel();
        $subjectModel = new SubjectModel();
        $roomModel = new RoomModel();
        $sectionModel = new SectionModel();

        if ($this->request->getMethod() === 'post') {
            // If teacher, force teacher_id from session
            if ($user && $user['role'] === 'teacher') {
                $teacherId = $user['teacher_id'];
            } else {
                $teacherId = $this->request->getPost('teacher_id');
            }

            $data = [
                'teacher_id' => $teacherId,
                'subject_id' => $this->request->getPost('subject_id'),
                'section_id' => $this->request->getPost('section_id'),
                'room_id' => $this->request->getPost('room_id'),
                'day_of_week' => $this->request->getPost('day_of_week'),
                'start_time' => $this->request->getPost('start_time'),
                'end_time' => $this->request->getPost('end_time'),
                'semester' => $this->request->getPost('semester'),
                'school_year' => $this->request->getPost('school_year'),
                'status' => 'draft',
                'ai_generated' => 0
            ];

            // For teachers, ensure teacherId exists
            if ($user && $user['role'] === 'teacher' && empty($teacherId)) {
                return redirect()->back()->with('error', 'Your account is not linked to a teacher record. Contact admin.');
            }

            // Check conflicts
            $conflicts = $this->scheduleModel->checkConflicts($data);
            if (!empty($conflicts)) {
                return redirect()->back()->with('errors', $conflicts);
            }

            if ($this->scheduleModel->insert($data)) {
                return redirect()->to('/schedules')->with('success', 'Schedule request submitted.');
            } else {
                return redirect()->back()->with('errors', $this->scheduleModel->errors());
            }
        }

        $data = [
            'title' => 'Request Schedule',
            'subjects' => $subjectModel->findAll(),
            'teachers' => $teacherModel->getActiveTeachers(),
            'rooms' => $roomModel->getAvailableRooms(),
            'sections' => $sectionModel->findAll(),
            'teacher_id' => $teacherId,
        ];

        return view('schedules/request', $data);
    }

    public function view($id)
    {
        $schedule = $this->scheduleModel->getScheduleWithDetails($id);

        if (!$schedule) {
            return redirect()->to('/schedules')->with('error', 'Schedule not found');
        }

        $data = [
            'title' => 'Schedule Details',
            'schedule' => $schedule
        ];

        return view('schedules/view', $data);
    }

    public function edit($id)
    {
        $schedule = $this->scheduleModel->find($id);

        if (!$schedule) {
            return redirect()->to('/schedules')->with('error', 'Schedule not found');
        }

        // Only admin and program chair can edit schedules
        $user = $this->currentUser;
        if (!$user || !in_array($user['role'], ['admin', 'program_chair'])) {
            return redirect()->to('/schedules')->with('error', 'Unauthorized: insufficient permissions to edit schedules.');
        }

        if ($this->request->getMethod() === 'post') {
            $data = [
                'teacher_id' => $this->request->getPost('teacher_id'),
                'subject_id' => $this->request->getPost('subject_id'),
                'section_id' => $this->request->getPost('section_id'),
                'room_id' => $this->request->getPost('room_id'),
                'day_of_week' => $this->request->getPost('day_of_week'),
                'start_time' => $this->request->getPost('start_time'),
                'end_time' => $this->request->getPost('end_time'),
                'semester' => $this->request->getPost('semester'),
                'school_year' => $this->request->getPost('school_year'),
                'status' => $this->request->getPost('status') ?? $schedule['status'],
            ];

            // Check for conflicts excluding the current schedule
            $conflicts = $this->scheduleModel->checkConflicts($data, $id);

            if (!empty($conflicts)) {
                return redirect()->back()->with('errors', $conflicts);
            }

            if ($this->scheduleModel->update($id, $data)) {
                return redirect()->to('/schedules')->with('success', 'Schedule updated successfully!');
            } else {
                return redirect()->back()->with('errors', $this->scheduleModel->errors());
            }
        }

        $teacherModel = new TeacherModel();
        $subjectModel = new SubjectModel();
        $roomModel = new RoomModel();
        $sectionModel = new SectionModel();

        $data = [
            'title' => 'Edit Schedule',
            'schedule' => $this->scheduleModel->getScheduleWithDetails($id),
            'teachers' => $teacherModel->getActiveTeachers(),
            'subjects' => $subjectModel->findAll(),
            'rooms' => $roomModel->getAvailableRooms(),
            'sections' => $sectionModel->findAll()
        ];

        return view('schedules/edit', $data);
    }

    public function delete($id)
    {
        $user = $this->currentUser;
        if (!$user || !in_array($user['role'], ['admin', 'program_chair'])) {
            return redirect()->to('/schedules')->with('error', 'Unauthorized: insufficient permissions to delete schedules.');
        }

        if ($this->scheduleModel->delete($id)) {
            return redirect()->to('/schedules')->with('success', 'Schedule deleted successfully!');
        } else {
            return redirect()->to('/schedules')->with('error', 'Failed to delete schedule');
        }
    }

    /**
     * Approve a single schedule and notify admins.
     * Accessible by program_chair and admin.
     */
    public function approve($id)
    {
        $user = $this->currentUser;
        if (!$user || !in_array($user['role'], ['admin', 'program_chair'])) {
            return redirect()->to('/schedules')->with('error', 'Unauthorized: insufficient permissions to approve schedules.');
        }

        $schedule = $this->scheduleModel->find($id);
        if (!$schedule) {
            return redirect()->to('/schedules')->with('error', 'Schedule not found');
        }

        // Update status to active
        $this->scheduleModel->update($id, ['status' => 'active']);

        // Notify admin users by email (best-effort)
        try {
            $userModel = new \App\Models\UserModel();
            $admins = $userModel->where('role', 'admin')->findAll();
            $emailService = \Config\Services::email();

            foreach ($admins as $admin) {
                if (!empty($admin['email']) && filter_var($admin['email'], FILTER_VALIDATE_EMAIL)) {
                    $emailService->setTo($admin['email']);
                    $emailService->setSubject("Schedule Approved (#{$id})");
                    $msg = "Schedule #{$id} was approved by {$user['email']} (role: {$user['role']}).\n";
                    $msg .= "Teacher ID: {$schedule['teacher_id']}\n";
                    $msg .= "View: " . base_url('schedules/view/' . $id) . "\n";
                    $emailService->setMessage($msg);
                    // best-effort send; suppress warnings
                    @ $emailService->send();
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Notify admin failed: ' . $e->getMessage());
        }

        return redirect()->to('/schedules')->with('success', 'Schedule approved and admins notified (if configured).');
    }

    /**
     * Approve all non-active schedules for a semester/school year and notify admins.
     * Accessible by program_chair and admin.
     */
    public function approveAll()
    {
        $user = $this->currentUser;
        if (!$user || !in_array($user['role'], ['admin', 'program_chair'])) {
            return redirect()->to('/schedules')->with('error', 'Unauthorized: insufficient permissions to approve schedules.');
        }

        $semester = $this->request->getPost('semester');
        $schoolYear = $this->request->getPost('school_year');

        if (empty($semester) || empty($schoolYear)) {
            return redirect()->to('/schedules')->with('error', 'Missing semester or school year');
        }

        // NOTE: This action should NOT modify core schedules.
        // Instead, write a small marker file in writable/ to indicate Program Chair approval
        // for the given semester and school year. Admin dashboard can read this marker.
        try {
            $record = [
                'semester' => $semester,
                'school_year' => $schoolYear,
                'approved_by' => $user['email'] ?? $user['id'] ?? 'unknown',
                'approved_by_role' => $user['role'],
                'approved_at' => date('c')
            ];

            $file = WRITEPATH . 'approvals.json';
            $all = [];
            if (is_file($file)) {
                $contents = file_get_contents($file);
                $all = json_decode($contents, true) ?? [];
            }

            // key by semester|schoolYear to allow quick lookup
            $key = $semester . '|' . $schoolYear;
            $all[$key] = $record;

            file_put_contents($file, json_encode($all, JSON_PRETTY_PRINT));

        } catch (\Throwable $e) {
            log_message('error', 'ApproveAll marker write failed: ' . $e->getMessage());
            return redirect()->to('/schedules')->with('error', 'Failed to record approval.');
        }

        return redirect()->to('/schedules?semester=' . urlencode($semester) . '&school_year=' . urlencode($schoolYear) . '&status=active')
            ->with('success', 'Program Chair approval recorded for admin dashboard.');
    }

    public function activate()
    {
        $user = $this->currentUser;
        if (!$user || !in_array($user['role'], ['admin', 'program_chair'])) {
            return redirect()->to('/schedules')->with('error', 'Unauthorized: insufficient permissions to activate schedules.');
        }

        $semester = $this->request->getPost('semester');
        $schoolYear = $this->request->getPost('school_year');

        if ($this->scheduleModel->activateDraftSchedules($semester, $schoolYear)) {
            return redirect()->to('/schedules')->with('success', 'Draft schedules activated successfully!');
        } else {
            return redirect()->to('/schedules')->with('error', 'Failed to activate schedules');
        }
    }

    /**
     * Delete all active schedules for a given semester and school year.
     * Admins and Program Chairs only. Uses POST (or GET fallback) params: semester, school_year
     */
    public function deleteAllActive()
    {
        $user = $this->currentUser;
        if (!$user || !in_array($user['role'], ['admin', 'program_chair'])) {
            return redirect()->to('/schedules')->with('error', 'Unauthorized: insufficient permissions to delete schedules.');
        }

        $semester = $this->request->getPost('semester') ?? $this->request->getGet('semester');
        $schoolYear = $this->request->getPost('school_year') ?? $this->request->getGet('school_year');

        if (empty($semester) || empty($schoolYear)) {
            return redirect()->to('/schedules')->with('error', 'Missing semester or school year');
        }

        try {
            // Count first for reporting
            $count = $this->scheduleModel
                ->where('semester', $semester)
                ->where('school_year', $schoolYear)
                ->where('status', 'active')
                ->countAllResults();

            if ($count == 0) {
                return redirect()->to('/schedules?semester=' . urlencode($semester) . '&school_year=' . urlencode($schoolYear))->with('info', 'No active schedules found to delete.');
            }

            // Delete matching active schedules
            $this->scheduleModel
                ->where('semester', $semester)
                ->where('school_year', $schoolYear)
                ->where('status', 'active')
                ->delete();

        } catch (\Throwable $e) {
            log_message('error', 'DeleteAllActive failed: ' . $e->getMessage());
            return redirect()->to('/schedules')->with('error', 'Failed to delete active schedules.');
        }

        return redirect()->to('/schedules?semester=' . urlencode($semester) . '&school_year=' . urlencode($schoolYear))->with('success', "Deleted {$count} active schedules for {$semester} {$schoolYear}.");
    }

    public function optimize()
    {
        $user = $this->currentUser;
        if (!$user || !in_array($user['role'], ['admin', 'program_chair'])) {
            return redirect()->to('/schedules')->with('error', 'Unauthorized: insufficient permissions to optimize schedules.');
        }

        $semester = $this->request->getPost('semester');
        $schoolYear = $this->request->getPost('school_year');

        // Get current schedules
        $schedules = $this->scheduleModel
            ->where('semester', $semester)
            ->where('school_year', $schoolYear)
            ->findAll();

        $aiScheduler = new AIScheduler();
        $result = $aiScheduler->optimizeSchedule($schedules);

        $message = $result['success'] ? "Schedule optimization completed successfully" : "Optimization failed";

        return redirect()->to('/schedules')->with('success', $message);
    }

    public function calendar()
    {
        $semester = $this->request->getGet('semester') ?? 'First Semester';
        $schoolYear = $this->request->getGet('school_year') ?? '2024-2025';

        // If the current user is a teacher, show only their schedules.
        $user = $this->currentUser;
        $requestedTeacher = $this->request->getGet('teacher_id');

        if ($user && $user['role'] === 'teacher' && !empty($user['teacher_id'])) {
            $schedules = $this->scheduleModel->getTeacherSchedule($user['teacher_id'], $semester, $schoolYear);
        } elseif (!empty($requestedTeacher) && $user && in_array($user['role'], ['admin', 'program_chair', 'dean'])) {
            // Allow privileged users to view a specific teacher's calendar via ?teacher_id=
            $schedules = $this->scheduleModel->getTeacherSchedule($requestedTeacher, $semester, $schoolYear);
        } else {
            $schedules = $this->scheduleModel->getSchedulesBySemester($semester, $schoolYear, 'active');
        }

        // Enrich schedules with section data if program is missing (fallback to SectionModel)
        $sectionModel = new \App\Models\SectionModel();
        $sectionCache = [];
        foreach ($schedules as &$schedule) {
            if ((empty($schedule['program']) || $schedule['program'] === null) && !empty($schedule['section_id'])) {
                $sid = $schedule['section_id'];
                if (!isset($sectionCache[$sid])) {
                    $sectionCache[$sid] = $sectionModel->find($sid);
                }
                if (!empty($sectionCache[$sid])) {
                    $sec = $sectionCache[$sid];
                    $schedule['program'] = $schedule['program'] ?? ($sec['program'] ?? '');
                    $schedule['section_name'] = $schedule['section_name'] ?? ($sec['section_name'] ?? null);
                    $schedule['level'] = $schedule['level'] ?? ($sec['level'] ?? null);
                }
            }
        }
        unset($schedule);

        // Organize schedules by day and time for calendar view
        $calendar = [];
        $timeSlots = [];
        
        foreach ($schedules as $schedule) {
            $day = $schedule['day_of_week'];
            $time = substr($schedule['start_time'], 0, 5);
            
            if (!isset($calendar[$day])) {
                $calendar[$day] = [];
            }
            
            if (!isset($calendar[$day][$time])) {
                $calendar[$day][$time] = [];
            }
            
            $calendar[$day][$time][] = $schedule;
            
            if (!in_array($time, $timeSlots)) {
                $timeSlots[] = $time;
            }
        }
        
        sort($timeSlots);

        $data = [
            'title' => 'Schedule Calendar',
            'calendar' => $calendar,
            'timeSlots' => $timeSlots,
            'semester' => $semester,
            'school_year' => $schoolYear
        ];

        return view('schedules/calendar', $data);
    }

    /**
     * Scan active schedules for conflicts and show results.
     */
    // (Scan conflicts feature removed)

    // (Export conflicts feature removed)
}
