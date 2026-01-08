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
        helper('school_year');
    }

    public function index()
    {
        $semester = $this->request->getGet('semester') ?? null;
        $schoolYear = $this->request->getGet('school_year') ?? null;
        // compute available years and semesters from schedules data
        $yearsRaw = $this->scheduleModel->select('school_year')
                        ->distinct()
                        ->orderBy('school_year', 'DESC')
                        ->findAll();
        $available_years = array_column($yearsRaw, 'school_year');

        if (empty($schoolYear)) {
            $schoolYear = !empty($available_years) ? $available_years[0] : default_school_year();
        }

        $semestersRaw = $this->scheduleModel->select('semester')
                        ->where('school_year', $schoolYear)
                        ->distinct()
                        ->orderBy('semester')
                        ->findAll();
        $available_semesters = array_column($semestersRaw, 'semester');

        if (empty($semester)) {
            $semester = !empty($available_semesters) ? $available_semesters[0] : 'First Semester';
        }

        // Read Program Chair approval marker for the selected semester/year (if any)
        $approval_marker = null;
        try {
            $file = WRITEPATH . 'approvals.json';
            if (is_file($file)) {
                $contents = @file_get_contents($file);
                $all = json_decode($contents, true) ?? [];
                $key = $semester . '|' . $schoolYear;
                if (isset($all[$key])) {
                    $approval_marker = $all[$key];
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Failed to read approvals marker in Schedules::index - ' . $e->getMessage());
        }
        $status = $this->request->getGet('status') ?? 'active';
            // Role-based: teachers see only their schedules; admin/dean/program chair see all
            $user = $this->currentUser;

            if ($user && $user['role'] === 'teacher' && $user['teacher_id']) {
                $schedules = $this->scheduleModel->getTeacherSchedule($user['teacher_id'], $semester, $schoolYear);
            } else {
                $schedules = $this->scheduleModel->getSchedulesBySemester($semester, $schoolYear, $status);
            }

            // Enrich schedules with section data if program is missing (same logic as calendar view)
            $sectionModel = new SectionModel();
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

            $data = [
                'title' => 'Schedules',
                'schedules' => $schedules,
                'semester' => $semester,
                'school_year' => $schoolYear,
                'status' => $status,
                'available_years' => $available_years,
                'available_semesters' => $available_semesters
                , 'approval_marker' => $approval_marker
            ];

            return view('schedules/index', $data);
    }

    public function create()
    {
        // Only admin and program chair can create schedules directly
        // Allow on localhost for testing when no authenticated session is present
        $user = $this->currentUser;
        $remote = $_SERVER['REMOTE_ADDR'] ?? '';
        $isLocal = in_array($remote, ['127.0.0.1', '::1']);
        if ((!$user || !in_array($user['role'], ['admin', 'program_chair'])) && !$isLocal) {
            return redirect()->to('/schedules')->with('error', 'Unauthorized: insufficient permissions to create schedules.');
        }

        if (strtolower($this->request->getMethod()) === 'post') {
            // collect diagnostics for POST
            $postedData = $this->request->getPost();
            try { log_message('info', 'Schedules::create POST received - keys: ' . json_encode(array_keys($postedData))); } catch (\Throwable $_) {}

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
                // Created by admin/program_chair via this form should be active immediately
                'status' => 'active',
                'ai_generated' => 0
            ];

            // Check for conflicts
            $conflicts = $this->scheduleModel->checkConflicts($data);

            if (!empty($conflicts)) {
                // Render create view with errors, posted input and diagnostics so user sees why it failed
                $teacherModel = new TeacherModel();
                $subjectModel = new SubjectModel();
                $roomModel = new RoomModel();
                $sectionModel = new SectionModel();

                // provide available school years and semesters for dropdowns
                $yearsRaw = $this->scheduleModel->select('school_year')->distinct()->orderBy('school_year', 'DESC')->findAll();
                $available_years = array_column($yearsRaw, 'school_year');
                $semestersRaw = $this->scheduleModel->select('semester')->distinct()->orderBy('semester')->findAll();
                $available_semesters = array_column($semestersRaw, 'semester');

                // Redirect back with diagnostics and preserve input so client sees the issues
                return redirect()->back()->withInput()->with('errors', $conflicts)->with('diagnostics', json_encode(['posted' => $postedData, 'conflicts' => $conflicts]));
            }

            log_message('info', 'Schedules::create inserting: ' . json_encode($data));
            $insertResult = $this->scheduleModel->insert($data);
            log_message('info', 'Schedules::create insertResult: ' . var_export($insertResult, true));
            if ($insertResult) {
                // Redirect to Active Schedules for the created semester/year so user can see it immediately
                return redirect()->to('/schedules?semester=' . urlencode($data['semester']) . '&school_year=' . urlencode($data['school_year']) . '&status=active')
                    ->with('success', 'Schedule created and activated successfully!');
            } else {
                $errs = $this->scheduleModel->errors();
                $dbError = null;
                try { $dbError = $this->scheduleModel->db->error(); } catch (\Throwable $e) { $dbError = ['message' => $e->getMessage()]; }
                log_message('error', 'Schedules::create insert failed: ' . json_encode($errs) . ' dbError: ' . json_encode($dbError));

                $teacherModel = new TeacherModel();
                $subjectModel = new SubjectModel();
                $roomModel = new RoomModel();
                $sectionModel = new SectionModel();

                $yearsRaw = $this->scheduleModel->select('school_year')->distinct()->orderBy('school_year', 'DESC')->findAll();
                $available_years = array_column($yearsRaw, 'school_year');
                $semestersRaw = $this->scheduleModel->select('semester')->distinct()->orderBy('semester')->findAll();
                $available_semesters = array_column($semestersRaw, 'semester');

                // Redirect back with diagnostics and preserve input so client sees model/db errors
                return redirect()->back()->withInput()->with('errors', $errs)->with('diagnostics', json_encode(['posted' => $postedData, 'model_errors' => $errs, 'db_error' => $dbError]));
            }
        }

        $teacherModel = new TeacherModel();
        $subjectModel = new SubjectModel();
        $roomModel = new RoomModel();
        $sectionModel = new SectionModel();

        // provide available school years and semesters for dropdowns (based on existing schedules)
        $yearsRaw = $this->scheduleModel->select('school_year')
                        ->distinct()
                        ->orderBy('school_year', 'DESC')
                        ->findAll();
        $available_years = array_column($yearsRaw, 'school_year');

        $semestersRaw = $this->scheduleModel->select('semester')
                        ->distinct()
                        ->orderBy('semester')
                        ->findAll();
        $available_semesters = array_column($semestersRaw, 'semester');

        $data = [
            'title' => 'Create Schedule',
            'subjects' => $subjectModel->findAll(),
            'teachers' => $teacherModel->getActiveTeachers(),
            'rooms' => $roomModel->getAvailableRooms(),
            'sections' => $sectionModel->findAll(),
            'available_years' => $available_years,
            'available_semesters' => $available_semesters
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

        if (strtolower($this->request->getMethod()) === 'post') {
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

        if (strtolower($this->request->getMethod()) === 'post') {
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
     * Archive a single schedule: append to CSV historical file and delete the schedule row
     */
    public function archive($id)
    {
        try {
            $user = $this->currentUser;
            if (!$user || !in_array($user['role'], ['admin', 'program_chair'])) {
                return redirect()->to('/schedules')->with('error', 'Unauthorized: insufficient permissions to archive schedules.');
            }

            $schedule = $this->scheduleModel->getScheduleWithDetails($id);
            if (!$schedule) {
                return redirect()->to('/schedules')->with('error', 'Schedule not found');
            }

        // Build CSV row fields matching data/historical_schedules.csv header
        $teacherName = trim(($schedule['first_name'] ?? '') . ' ' . ($schedule['last_name'] ?? '')) ?: ($schedule['employee_id'] ?? '');
        $subjectName = (isset($schedule['subject_code']) ? $schedule['subject_code'] . ' - ' : '') . ($schedule['subject_name'] ?? '');
        $roomName = $schedule['room_number'] ?? '';

        $row = [
            $schedule['id'] ?? '',
            $schedule['teacher_id'] ?? '',
            $teacherName,
            $schedule['subject_id'] ?? '',
            $subjectName,
            $schedule['section_id'] ?? '',
            $schedule['section_name'] ?? '',
            $schedule['room_id'] ?? '',
            $roomName,
            $schedule['day_of_week'] ?? '',
            $schedule['start_time'] ?? '',
            $schedule['end_time'] ?? '',
            $schedule['semester'] ?? '',
            $schedule['school_year'] ?? '',
            $schedule['status'] ?? '',
            $schedule['ai_generated'] ?? 0,
            $schedule['confidence_score'] ?? '',
            $schedule['created_at'] ?? date('Y-m-d H:i:s')
        ];

        // Determine project root and CSV path
        $projectRoot = realpath(__DIR__ . '/../../');
        $csvDir = $projectRoot . DIRECTORY_SEPARATOR . 'data';
        if (!is_dir($csvDir)) {
            @mkdir($csvDir, 0777, true);
        }
        $csvPath = $csvDir . DIRECTORY_SEPARATOR . 'historical_schedules.csv';

        // Header used by CSV exporter
        $header = ['id','teacher_id','teacher_name','subject_id','subject_name','section_id','section_name','room_id','room_name','day_of_week','start_time','end_time','semester','school_year','status','ai_generated','confidence_score','created_at'];

        // Append row safely
        try {
            // Always write to a timestamped CSV that includes the school year to avoid lock contention
            $schoolYearSafe = isset($row[13]) && !empty($row[13]) ? preg_replace('/[^A-Za-z0-9_\-]/', '_', $row[13]) : date('Y');
            $tsPath = $csvDir . DIRECTORY_SEPARATOR . 'historical_schedules_' . $schoolYearSafe . '_' . date('Ymd_His') . '.csv';
            $fp = @fopen($tsPath, 'a');

            if (!$fp) {
                throw new \RuntimeException('Failed to open timestamped CSV for appending: ' . $tsPath);
            }

            $writeHeader = !file_exists($tsPath) || filesize($tsPath) === 0;
            if ($writeHeader) {
                fputcsv($fp, $header);
            }

            fputcsv($fp, $row);
            fclose($fp);
            log_message('info', 'Archive wrote to timestamped CSV: ' . $tsPath);
            $usedCsvPath = $tsPath;
        } catch (\Throwable $e) {
            log_message('error', 'Archive CSV write failed: ' . $e->getMessage());
            return redirect()->to('/schedules')->with('error', 'Failed to write to historical CSV file.');
        }

        // Delete the schedule so it disappears from UI
            try {
                $this->scheduleModel->delete($id);
            } catch (\Throwable $e) {
                log_message('error', 'Archive delete failed: ' . $e->getMessage());
                return redirect()->to('/schedules')->with('error', 'Failed to delete schedule after archiving.');
            }

            return redirect()->to('/schedules?semester=' . urlencode($schedule['semester']) . '&school_year=' . urlencode($schedule['school_year']) . '&status=active')->with('success', 'Schedule archived to CSV and removed from active schedules.');
        } catch (\Throwable $e) {
            log_message('error', 'Archive error: ' . $e->getMessage());
            return redirect()->to('/schedules')->with('error', 'An unexpected error occurred while archiving.');
        }
    }

    /**
     * Archive all active schedules for a semester/school year: append to CSV and delete them
     */
    public function archiveAll()
    {
        try {
            $user = $this->currentUser;
            if (!$user || !in_array($user['role'], ['admin', 'program_chair'])) {
                return redirect()->to('/schedules')->with('error', 'Unauthorized: insufficient permissions to archive schedules.');
            }

            $semester = $this->request->getPost('semester') ?? $this->request->getGet('semester');
            $schoolYear = $this->request->getPost('school_year') ?? $this->request->getGet('school_year') ?? default_school_year();

            if (empty($semester) || empty($schoolYear)) {
                return redirect()->to('/schedules')->with('error', 'Missing semester or school year');
            }

            $schedules = $this->scheduleModel->getSchedulesBySemester($semester, $schoolYear, 'active');
            if (empty($schedules)) {
                return redirect()->to('/schedules?semester=' . urlencode($semester) . '&school_year=' . urlencode($schoolYear))->with('info', 'No active schedules found to archive.');
            }

            // CSV path
            $projectRoot = realpath(__DIR__ . '/../../');
            $csvDir = $projectRoot . DIRECTORY_SEPARATOR . 'data';
            if (!is_dir($csvDir)) {
                @mkdir($csvDir, 0777, true);
            }
            $csvPath = $csvDir . DIRECTORY_SEPARATOR . 'historical_schedules.csv';
            $header = ['id','teacher_id','teacher_name','subject_id','subject_name','section_id','section_name','room_id','room_name','day_of_week','start_time','end_time','semester','school_year','status','ai_generated','confidence_score','created_at'];

            try {
                // Always create a timestamped CSV file that includes the school year
                $schoolYearSafe = preg_replace('/[^A-Za-z0-9_\-]/', '_', $schoolYear);
                $tsPath = $csvDir . DIRECTORY_SEPARATOR . 'historical_schedules_' . $schoolYearSafe . '_' . date('Ymd_His') . '.csv';
                $fp = @fopen($tsPath, 'a');

                if (!$fp) {
                    throw new \RuntimeException('Failed to open timestamped CSV for appending: ' . $tsPath);
                }

                $writeHeader = !file_exists($tsPath) || filesize($tsPath) === 0;
                if ($writeHeader) {
                    fputcsv($fp, $header);
                }

                foreach ($schedules as $schedule) {
                    $teacherName = trim(($schedule['first_name'] ?? '') . ' ' . ($schedule['last_name'] ?? '')) ?: ($schedule['employee_id'] ?? '');
                    $subjectName = (isset($schedule['subject_code']) ? $schedule['subject_code'] . ' - ' : '') . ($schedule['subject_name'] ?? '');
                    $roomName = $schedule['room_number'] ?? '';

                    $row = [
                        $schedule['id'] ?? '',
                        $schedule['teacher_id'] ?? '',
                        $teacherName,
                        $schedule['subject_id'] ?? '',
                        $subjectName,
                        $schedule['section_id'] ?? '',
                        $schedule['section_name'] ?? '',
                        $schedule['room_id'] ?? '',
                        $roomName,
                        $schedule['day_of_week'] ?? '',
                        $schedule['start_time'] ?? '',
                        $schedule['end_time'] ?? '',
                        $schedule['semester'] ?? '',
                        $schedule['school_year'] ?? '',
                        $schedule['status'] ?? '',
                        $schedule['ai_generated'] ?? 0,
                        $schedule['confidence_score'] ?? '',
                        $schedule['created_at'] ?? date('Y-m-d H:i:s')
                    ];

                    fputcsv($fp, $row);
                }

                fclose($fp);
                log_message('info', 'ArchiveAll wrote to timestamped CSV: ' . $tsPath);
                $usedCsvPath = $tsPath;
            } catch (\Throwable $e) {
                log_message('error', 'ArchiveAll CSV write failed: ' . $e->getMessage());
                return redirect()->to('/schedules')->with('error', 'Failed to write to historical CSV file.');
            }

            // Delete them from schedules table
            try {
                $this->scheduleModel
                    ->where('semester', $semester)
                    ->where('school_year', $schoolYear)
                    ->where('status', 'active')
                    ->delete();
            } catch (\Throwable $e) {
                log_message('error', 'ArchiveAll delete failed: ' . $e->getMessage());
                return redirect()->to('/schedules')->with('error', 'Failed to delete schedules after archiving.');
            }

            return redirect()->to('/schedules?semester=' . urlencode($semester) . '&school_year=' . urlencode($schoolYear) . '&status=active')->with('success', 'Archived ' . count($schedules) . ' schedules to CSV and removed them from active schedules.');
        } catch (\Throwable $e) {
            log_message('error', 'ArchiveAll error: ' . $e->getMessage());
            return redirect()->to('/schedules')->with('error', 'An unexpected error occurred while archiving schedules.');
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
        $schoolYear = $this->request->getPost('school_year') ?? default_school_year();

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
        $schoolYear = $this->request->getPost('school_year') ?? $this->request->getGet('school_year') ?? default_school_year();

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

    /**
     * Export schedules as PDF.
     * Accepts optional GET params: teacher_id, semester, school_year, status
     */
    public function exportPdf()
    {
        $user = $this->currentUser;

        // Immediate direct-path debug write (fallback if WRITEPATH or CI logging isn't working)
        try {
            $projectRoot = realpath(__DIR__ . '/../../');
            if ($projectRoot) {
                $directDbg = $projectRoot . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'debug_pdf_export_direct.log';
                $directLine = date('c') . ' | ENTRY | user:' . ($user['email'] ?? ($user['id'] ?? 'guest')) . ' | url:' . (isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '') . PHP_EOL;
                @file_put_contents($directDbg, $directLine, FILE_APPEND | LOCK_EX);
                @error_log(trim($directLine));
            }
        } catch (\Throwable $_) {
            // ignore
        }
        $semester = $this->request->getGet('semester') ?? 'First Semester';
        $schoolYear = $this->request->getGet('school_year') ?? default_school_year();
        $status = $this->request->getGet('status') ?? 'active';
        $teacherId = $this->request->getGet('teacher_id');

        // Require authentication for exports unless teacher_id is explicitly provided
        if (!$user && empty($teacherId)) {
            return redirect()->to('/auth/login');
        }

        // Log request for debugging (primary logger and a lightweight fallback file)
        try {
            $caller = $user['email'] ?? ($user['id'] ?? 'guest');
            log_message('info', 'Export PDF requested by: ' . $caller . ' | semester=' . $semester . ' | school_year=' . $schoolYear . ' | status=' . $status . ' | teacher_id=' . ($teacherId ?? ''));
        } catch (\Throwable $e) {
            // ignore logging failures
        }

        // Fallback debug file (use WRITEPATH which should be writable). This helps when the CI logger is not creating today's log file.
        try {
            $dbgFile = WRITEPATH . 'debug_pdf_export.log';
            $dbgLine = date('c') . ' | REQUEST | user:' . ($user['email'] ?? ($user['id'] ?? 'guest')) . ' | semester=' . $semester . ' | school_year=' . $schoolYear . ' | status=' . $status . ' | teacher_id=' . ($teacherId ?? '') . PHP_EOL;
            @file_put_contents($dbgFile, $dbgLine, FILE_APPEND | LOCK_EX);
        } catch (\Throwable $_) {
            // ignore
        }

        // Determine which schedules to export
        if (!empty($teacherId)) {
            $schedules = $this->scheduleModel->getTeacherSchedule($teacherId, $semester, $schoolYear);
            $title = 'Teacher Schedule';
        } else {
            // If current user is a teacher and no teacher_id provided, export their schedule
            if ($user && $user['role'] === 'teacher' && !empty($user['teacher_id'])) {
                $schedules = $this->scheduleModel->getTeacherSchedule($user['teacher_id'], $semester, $schoolYear);
                $title = 'My Schedule';
            } else {
                // Admin / program chair export: export by semester/school_year/status
                $schedules = $this->scheduleModel->getSchedulesBySemester($semester, $schoolYear, $status);
                $title = 'Schedules - ' . ucfirst($status);
            }
        }

        $data = [
            'schedules' => $schedules,
            'semester' => $semester,
            'school_year' => $schoolYear,
            'title' => $title
        ];

        // Ensure each schedule has `program`, `section_name`, and `level` available
        // by falling back to the SectionModel when those fields are missing.
        try {
            $sectionModel = new SectionModel();
            $sectionCache = [];
            foreach ($schedules as &$sch) {
                if ((empty($sch['program']) || $sch['program'] === null) && !empty($sch['section_id'])) {
                    $sid = $sch['section_id'];
                    if (!isset($sectionCache[$sid])) {
                        $sectionCache[$sid] = $sectionModel->find($sid);
                    }
                    if (!empty($sectionCache[$sid])) {
                        $sec = $sectionCache[$sid];
                        $sch['program'] = $sch['program'] ?? ($sec['program'] ?? '');
                        $sch['section_name'] = $sch['section_name'] ?? ($sec['section_name'] ?? null);
                        $sch['level'] = $sch['level'] ?? ($sec['level'] ?? null);
                    }
                }
            }
            unset($sch);
        } catch (\Throwable $_) {
            // Non-fatal: PDF export can still proceed without program data.
        }

        // Ensure the view uses the enriched schedules array
        $data['schedules'] = $schedules;

        // Render HTML view for PDF
        try {
            $html = view('schedules/pdf', $data);
        } catch (\Throwable $e) {
            // Log detailed exception info and write a small debug file to writable for easier diagnosis
            $msg = 'PDF view render failed: ' . $e->getMessage();
            $details = $msg . "\nFile: " . $e->getFile() . "\nLine: " . $e->getLine() . "\nTrace:\n" . $e->getTraceAsString();
            log_message('error', $details);
            try {
                @file_put_contents(WRITEPATH . 'debug_pdf_export.log', date('c') . ' | ' . $details . PHP_EOL . PHP_EOL, FILE_APPEND | LOCK_EX);
            } catch (\Throwable $_) {
                // ignore write failures
            }
            return redirect()->back()->with('error', 'Failed to render PDF content. Check logs for details.');
        }

        // Defensive checks and cleanup before calling TCPDF
        // Clear any stray output buffers to avoid mixed output (TCPDF can be sensitive to prior output)
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        // Ensure TCPDF is available (don't pass a leading backslash to class_exists)
        if (!class_exists('TCPDF')) {
            log_message('error', 'TCPDF class not found. Ensure composer dependencies are installed.');
            return redirect()->back()->with('error', 'PDF generation library not available. Run "composer install".');
        }

        // If there are no schedules, return early
        if (empty($schedules)) {
            return redirect()->back()->with('info', 'No schedules to export for the selected filters.');
        }

        // Use TCPDF to generate PDF (tcpdf is in composer.json)
        try {
            $pdf = new \TCPDF();
            $pdf->SetCreator('AI Scheduler');
            $pdf->SetAuthor('AI Scheduler');
            $pdf->SetTitle($data['title']);
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);
            $pdf->SetMargins(15, 10, 15);
            $pdf->AddPage();
            // Ensure a Unicode-capable font is selected for proper rendering (DejaVu Sans is bundled with TCPDF)
            try {
                $pdf->SetFont('dejavusans', '', 10);
            } catch (\Throwable $_) {
                // Fall back gracefully if the font isn't present
                @log_message('warning', 'Failed to set DejaVu font for TCPDF, continuing with defaults.');
            }
            $pdf->writeHTML($html, true, false, true, false, '');

            // Generate PDF as string and return via CodeIgniter response to avoid TCPDF exit()
            $pdfData = $pdf->Output('', 'S');
            log_message('info', 'PDF generated for export: ' . strlen($pdfData) . ' bytes');
            $filename = preg_replace('/[^A-Za-z0-9_\-]/', '_', $data['title']) . '_' . str_replace(' ', '_', $semester) . '_' . $schoolYear . '.pdf';

            $this->response->setHeader('Content-Type', 'application/pdf');
            $this->response->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');
            $this->response->setHeader('Content-Length', (string) strlen($pdfData));
            $this->response->setBody($pdfData);

            return $this->response;
        } catch (\Throwable $e) {
            log_message('error', 'PDF export failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to generate PDF. Check logs.');
        }
    }

    public function calendar()
    {
        $semester = $this->request->getGet('semester') ?? 'First Semester';
        $schoolYear = $this->request->getGet('school_year') ?? default_school_year();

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

    /**
     * Simple ping endpoint for debugging controller reachability and writable file writes.
     * Visit: /schedules/ping
     */
    public function ping()
    {
        try {
            $projectRoot = realpath(__DIR__ . '/../../');
            $writable = $projectRoot . DIRECTORY_SEPARATOR . 'writable';

            $lines = [];
            $lines[] = date('c') . ' | PING | pid:' . getmypid() . ' | uri:' . ($_SERVER['REQUEST_URI'] ?? '') . PHP_EOL;

            // write to debug_pdf_export_direct.log
            @file_put_contents($writable . DIRECTORY_SEPARATOR . 'debug_pdf_export_direct.log', implode('', $lines), FILE_APPEND | LOCK_EX);

            // write to debug_pdf_export.log
            @file_put_contents($writable . DIRECTORY_SEPARATOR . 'debug_pdf_export.log', implode('', $lines), FILE_APPEND | LOCK_EX);

            // return plain text so CI won't try to render a view
            return $this->response->setBody('PING OK')->setStatusCode(200)->setHeader('Content-Type', 'text/plain');
        } catch (\Throwable $e) {
            @file_put_contents(__DIR__ . DIRECTORY_SEPARATOR . 'ping_error.log', $e->getMessage(), FILE_APPEND | LOCK_EX);
            return $this->response->setBody('PING FAILED')->setStatusCode(500)->setHeader('Content-Type', 'text/plain');
        }
    }

    /**
     * Scan active schedules for conflicts (teacher/room/section) for a semester and school year.
     * Returns JSON with a list of conflicts.
     */
    public function scanConflicts()
    {
        $semester = $this->request->getGet('semester') ?? 'First Semester';
        $schoolYear = $this->request->getGet('school_year') ?? default_school_year();

        $user = $this->currentUser;
        if (!$user || !in_array($user['role'], ['admin', 'program_chair', 'dean', 'teacher'])) {
            // Allow teachers but require authentication
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'error' => 'Unauthorized']);
        }

        // Only scan ACTIVE schedules (not drafts)
        $schedules = $this->scheduleModel->getSchedulesBySemester($semester, $schoolYear, 'active');

        $conflicts = [];

        // normalize times and detect overlap
        $overlaps = function($aStart, $aEnd, $bStart, $bEnd) {
            $aS = strtotime($aStart);
            $aE = strtotime($aEnd);
            $bS = strtotime($bStart);
            $bE = strtotime($bEnd);
            if ($aS === false || $aE === false || $bS === false || $bE === false) return false;
            return ($aS < $bE) && ($bS < $aE);
        };

        $count = count($schedules);
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $a = $schedules[$i];
                $b = $schedules[$j];

                // Only compare same day
                if (($a['day_of_week'] ?? '') !== ($b['day_of_week'] ?? '')) continue;

                if (empty($a['start_time']) || empty($a['end_time']) || empty($b['start_time']) || empty($b['end_time'])) continue;

                if (!$overlaps($a['start_time'], $a['end_time'], $b['start_time'], $b['end_time'])) continue;

                $timeRange = date('g:i A', strtotime($a['start_time'])) . ' - ' . date('g:i A', strtotime($a['end_time']));

                // Teacher conflict
                if (!empty($a['teacher_id']) && !empty($b['teacher_id']) && $a['teacher_id'] == $b['teacher_id']) {
                    $conflicts[] = [
                        'type' => 'teacher',
                        'teacher_id' => $a['teacher_id'],
                        'teacher_name' => trim(($a['first_name'] ?? '') . ' ' . ($a['last_name'] ?? '')),
                        'day' => $a['day_of_week'],
                        'time' => $timeRange,
                        'schedules' => [$a['id'] ?? null, $b['id'] ?? null]
                    ];
                }

                // Room conflict
                if (!empty($a['room_id']) && !empty($b['room_id']) && $a['room_id'] == $b['room_id']) {
                    $conflicts[] = [
                        'type' => 'room',
                        'room_id' => $a['room_id'],
                        'room_name' => $a['room_number'] ?? ($a['room_id'] ?? null),
                        'day' => $a['day_of_week'],
                        'time' => $timeRange,
                        'schedules' => [$a['id'] ?? null, $b['id'] ?? null]
                    ];
                }

                // Section conflict
                if (!empty($a['section_id']) && !empty($b['section_id']) && $a['section_id'] == $b['section_id']) {
                    $conflicts[] = [
                        'type' => 'section',
                        'section_id' => $a['section_id'],
                        'section_name' => $a['section_name'] ?? ($a['section_id'] ?? null),
                        'day' => $a['day_of_week'],
                        'time' => $timeRange,
                        'schedules' => [$a['id'] ?? null, $b['id'] ?? null]
                    ];
                }
            }
        }

        // Compute per-teacher workload summary (minutes, sessions, distinct subjects/sections)
        $workload = [];
        foreach ($schedules as $s) {
            $tid = $s['teacher_id'] ?? null;
            if (empty($tid)) continue;
            if (!isset($workload[$tid])) {
                $workload[$tid] = [
                    'teacher_id' => $tid,
                    'teacher_name' => trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? '')),
                    'minutes' => 0,
                    'sessions' => 0,
                    'subjects' => [],
                    'sections' => [],
                    'schedules' => [],
                    'ai_generated_count' => 0
                ];
            }
            $start = strtotime($s['start_time'] ?? '');
            $end = strtotime($s['end_time'] ?? '');
            $mins = 0;
            if ($start !== false && $end !== false && $end > $start) {
                $mins = intval(round(($end - $start) / 60));
            }
            $workload[$tid]['minutes'] += $mins;
            $workload[$tid]['sessions'] += 1;
            if (!empty($s['ai_generated'])) $workload[$tid]['ai_generated_count'] += 1;
            if (!empty($s['subject_id'])) $workload[$tid]['subjects'][$s['subject_id']] = true;
            if (!empty($s['section_id'])) $workload[$tid]['sections'][$s['section_id']] = true;
            $workload[$tid]['schedules'][] = $s['id'] ?? null;
        }

        // Compute averages and fairness reasons
        $totalTeachers = count($workload);
        $totalMinutes = 0;
        $totalSessions = 0;
        foreach ($workload as $tid => $w) {
            $totalMinutes += $w['minutes'];
            $totalSessions += $w['sessions'];
        }
        $avgMinutes = $totalTeachers ? intval(round($totalMinutes / $totalTeachers)) : 0;
        $avgSessions = $totalTeachers ? intval(round($totalSessions / $totalTeachers)) : 0;

        $workloadSummary = ['avg_minutes' => $avgMinutes, 'avg_sessions' => $avgSessions, 'overloaded' => 0, 'underloaded' => 0];
        foreach ($workload as $tid => &$w) {
            $w['distinct_subjects'] = count($w['subjects']);
            $w['distinct_sections'] = count($w['sections']);
            // convert maps to lists for JSON
            $w['subjects'] = array_keys($w['subjects']);
            $w['sections'] = array_keys($w['sections']);

            $w['fairness'] = 'fair';
            $w['reasons'] = [];
            if ($avgMinutes > 0 && $w['minutes'] > intval($avgMinutes * 1.25)) {
                $w['fairness'] = 'overloaded';
                $w['reasons'][] = 'Assigned more hours than peers (above 25% of average)';
                $workloadSummary['overloaded']++;
            } elseif ($avgMinutes > 0 && $w['minutes'] < intval($avgMinutes * 0.75)) {
                $w['fairness'] = 'underloaded';
                $w['reasons'][] = 'Assigned fewer hours than peers (below 25% of average)';
                $workloadSummary['underloaded']++;
            }
            // Many sections reason
            if ($w['distinct_sections'] > 1) {
                $w['reasons'][] = 'Assigned to multiple sections (' . $w['distinct_sections'] . ')';
            }
            // Many subjects reason
            if ($w['distinct_subjects'] > 3) {
                $w['reasons'][] = 'Assigned multiple different subjects (' . $w['distinct_subjects'] . ')';
            }
            // High session count
            if ($avgSessions > 0 && $w['sessions'] > intval($avgSessions * 1.5)) {
                $w['reasons'][] = 'High number of sessions compared to peers';
            }
            // AI assignment share
            $w['ai_generated_count'] = $w['ai_generated_count'] ?? 0;
            $w['ai_generated_pct'] = $w['sessions'] > 0 ? round(($w['ai_generated_count'] / $w['sessions']) * 100) : 0;

            // Attempt to get an ML-generated concise reason. If the script fails or isn't available,
            // fall back to the existing heuristic-based text assembled from $w['reasons'].
            try {
                // Prefer the simple historical scanner script
                $pred = $this->predictWhyAssigned($w, $avgMinutes);
                if (!empty($pred) && is_array($pred) && isset($pred['reason'])) {
                    $w['why_assigned'] = $pred['reason'];
                    $w['why_source'] = $pred['model_used'] ?? 'historical';
                    $w['why_confidence'] = $pred['confidence'] ?? 'low';
                    $w['why_basis_count'] = $pred['basis_count'] ?? 0;
                } else {
                    $w['why_assigned'] = !empty($w['reasons']) ? implode('; ', $w['reasons']) : 'Assigned per historical/department constraints';
                    $w['why_source'] = 'heuristic';
                    $w['why_confidence'] = 'low';
                    $w['why_basis_count'] = 0;
                }
            } catch (\Throwable $_) {
                $w['why_assigned'] = !empty($w['reasons']) ? implode('; ', $w['reasons']) : 'Assigned per historical/department constraints';
                $w['why_source'] = 'heuristic';
                $w['why_confidence'] = 'low';
                $w['why_basis_count'] = 0;
            }
        }
        unset($w);

        return $this->response->setJSON([
            'success' => true,
            'conflicts' => $conflicts,
            'count' => count($conflicts),
            'workload' => array_values($workload),
            'workload_summary' => $workloadSummary
        ]);
    }

    /**
     * Predict a concise why-assigned string using the Python ML helper.
     * Falls back to null on error.
     */
    protected function predictWhyAssigned(array $w, $avgMinutes = 0)
    {
        try {
            $projectRoot = realpath(__DIR__ . '/../../');
            $scriptsDir = $projectRoot . DIRECTORY_SEPARATOR . 'scripts';
            // Prefer the lightweight historical scanner
            $histScript = $scriptsDir . DIRECTORY_SEPARATOR . 'reason_historical.py';
            $feat = [
                'teacher_id' => $w['teacher_id'] ?? null,
                'teacher_name' => $w['teacher_name'] ?? null,
                'minutes' => $w['minutes'] ?? 0,
                'sessions' => $w['sessions'] ?? 0,
                'distinct_subjects' => $w['distinct_subjects'] ?? 0,
                'distinct_sections' => $w['distinct_sections'] ?? 0,
                'ai_generated_pct' => $w['ai_generated_pct'] ?? 0,
                'semester' => $this->request->getGet('semester') ?? '',
                'school_year' => $this->request->getGet('school_year') ?? ''
            ];

            $input = json_encode($feat);

            if (is_file($histScript)) {
                $cmd = 'python ' . escapeshellarg($histScript) . ' --input-json ' . escapeshellarg($input) . ' 2>&1';
                $out = @shell_exec($cmd);
                $trim = trim((string) $out);
                // Debug: write script command and output to writable reason debug log for diagnosis
                try {
                    $dbg = WRITEPATH . 'reason_historical_debug.log';
                    $dbgLine = date('c') . " | HIST_CMD: " . $cmd . PHP_EOL;
                    $dbgLine .= date('c') . " | HIST_OUT: " . substr($trim, 0, 2000) . PHP_EOL . PHP_EOL;
                    @file_put_contents($dbg, $dbgLine, FILE_APPEND | LOCK_EX);
                } catch (\Throwable $_) {
                    // ignore debug write failures
                }
                if ($trim !== '') {
                    $json = @json_decode($trim, true);
                    if (is_array($json)) {
                        if (isset($json['reason'])) {
                            return [
                                'reason' => $this->normalizeReason($json['reason']),
                                'model_used' => $json['model_used'] ?? 'historical_scan',
                                'confidence' => $json['confidence'] ?? 'low',
                                'basis_count' => $json['basis_count'] ?? 0
                            ];
                        }
                        // script returned JSON but no reason -> log and fallback
                        log_message('warning', 'reason_historical returned JSON without reason: ' . $trim);
                        return null;
                    }
                    // If output looks like JSON but failed to decode, treat as error and log
                    if (strpos($trim, '{') === 0 || strpos($trim, '[') === 0) {
                        log_message('warning', 'reason_historical returned invalid JSON: ' . $trim);
                        return null;
                    }
                    // plain text output: treat as reason
                    return [
                        'reason' => $this->normalizeReason($trim),
                        'model_used' => 'historical_scan',
                        'confidence' => 'low',
                        'basis_count' => 0
                    ];
                }
            }
            // Fallback: if an older ML script exists, try it
            $mlScript = $scriptsDir . DIRECTORY_SEPARATOR . 'reason_model.py';
            if (is_file($mlScript)) {
                $cmd = 'python ' . escapeshellarg($mlScript) . ' predict --input-json ' . escapeshellarg($input) . ' 2>&1';
                    $out = @shell_exec($cmd);
                    $trim = trim((string) $out);
                    // Debug ML script output
                    try {
                        $dbg = WRITEPATH . 'reason_model_debug.log';
                        $dbgLine = date('c') . " | ML_CMD: " . $cmd . PHP_EOL;
                        $dbgLine .= date('c') . " | ML_OUT: " . substr($trim, 0, 2000) . PHP_EOL . PHP_EOL;
                        @file_put_contents($dbg, $dbgLine, FILE_APPEND | LOCK_EX);
                    } catch (\Throwable $_) {
                        // ignore
                    }
                if ($trim !== '') {
                    $json = @json_decode($trim, true);
                    if (is_array($json)) {
                        if (isset($json['reason'])) {
                            return [
                                'reason' => $this->normalizeReason($json['reason']),
                                'model_used' => $json['model_used'] ?? 'reason_model',
                                'confidence' => $json['confidence'] ?? 'low',
                                'basis_count' => $json['basis_count'] ?? 0
                            ];
                        }
                        log_message('warning', 'reason_model returned JSON without reason: ' . $trim);
                        return null;
                    }
                    if (strpos($trim, '{') === 0 || strpos($trim, '[') === 0) {
                        log_message('warning', 'reason_model returned invalid JSON: ' . $trim);
                        return null;
                    }
                    return [
                        'reason' => $this->normalizeReason($trim),
                        'model_used' => 'reason_model',
                        'confidence' => 'low',
                        'basis_count' => 0
                    ];
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'predictWhyAssigned failed: ' . $e->getMessage());
        }
        return null;
    }

    /**
     * Normalize a reason string into a single readable sentence.
     */
    protected function normalizeReason($text)
    {
        if (empty($text)) return '';
        // strip HTML if any
        $t = trim(strip_tags((string) $text));
        // replace semicolons, multiple spaces and newlines with comma separators
        $t = preg_replace('/\s*[;|\n]+\s*/', ', ', $t);
        $t = preg_replace('/\s*,\s*/', ', ', $t);
        $t = preg_replace('/\s+/', ' ', $t);
        $t = trim($t, " ,;.");
        // ensure sentence case and ending period
        $t = ucfirst($t);
        if (!preg_match('/[\.\?\!]$/', $t)) {
            $t .= '.';
        }
        return $t;
    }
}
