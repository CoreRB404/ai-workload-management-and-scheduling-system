<?php

namespace App\Controllers;

use App\Models\ScheduleModel;
use App\Models\TeacherModel;
use App\Models\SubjectModel;
use App\Models\RoomModel;
use App\Models\SectionModel;
use App\Models\DraftScheduleModel;
use App\Libraries\AIScheduler;

class Dashboard extends BaseController
{
    protected $scheduleModel;
    protected $teacherModel;
    protected $subjectModel;
    protected $roomModel;
    protected $sectionModel;
    protected $draftScheduleModel;

    public function __construct()
    {
        $this->scheduleModel = new ScheduleModel();
        $this->teacherModel = new TeacherModel();
        $this->subjectModel = new SubjectModel();
        $this->roomModel = new RoomModel();
        $this->sectionModel = new SectionModel();
        $this->draftScheduleModel = new DraftScheduleModel();
        helper('school_year');
    }

    /**
     * Safely execute a count or other DB call that might fail due to missing columns/schema.
     * Returns the result of the callable or 0 on error and logs the exception.
     */
    protected function safeCount(callable $fn)
    {
        try {
            return $fn();
        } catch (\Exception $e) {
            log_message('error', 'Dashboard::safeCount caught exception: ' . $e->getMessage());
            return 0;
        }
    }

    public function index()
    {
        // Role based dashboard routing
        $userId = session()->get('user_id');
        if ($userId) {
            $userModel = new \App\Models\UserModel();
            $user = $userModel->find($userId);
            $role = $user['role'] ?? 'admin';

            switch ($role) {
                case 'teacher':
                    // Find teacher's record (assumes teacher_id is set on users when created)
                    $teacherId = $user['teacher_id'] ?? null;
                    $semester = $this->request->getGet('semester') ?? 'First Semester';
                    $schoolYear = $this->request->getGet('school_year') ?? default_school_year();

                    $schedules = [];
                    $teacher_name = null;
                    if ($teacherId) {
                        $schedules = $this->scheduleModel->getTeacherSchedule($teacherId, $semester, $schoolYear);
                        $teacherData = $this->teacherModel->find($teacherId);
                        $teacher_name = $teacherData ? $this->teacherModel->getFullName($teacherData) : null;
                    }

                    return view('dashboard/teacher', [
                        'title' => 'Teacher Dashboard',
                        'schedules' => $schedules,
                        'teacher_name' => $teacher_name,
                    ]);

                case 'dean':
                    $semester = $this->request->getGet('semester') ?? 'First Semester';
                    $schoolYear = $this->request->getGet('school_year') ?? default_school_year();

                    // draft_schedules table doesn't have 'status' column; count drafts by semester/year
                    $pendingDrafts = $this->draftScheduleModel->where('semester', $semester)
                                                             ->where('school_year', $schoolYear)
                                                             ->countAllResults();

                    return view('dashboard/dean', [
                        'title' => 'Dean Dashboard',
                        'dean_name' => $user['email'],
                        'total_teachers' => $this->safeCount(function() { return $this->teacherModel->where('status', 'active')->countAllResults(); }),
                        'total_sections' => $this->safeCount(function() { return $this->sectionModel->countAllResults(); }),
                        'active_schedules' => $this->safeCount(function() { return $this->scheduleModel->where('status', 'active')->countAllResults(); }),
                        'total_subjects' => $this->safeCount(function() { return $this->subjectModel->countAllResults(); }),
                        'total_rooms' => $this->safeCount(function() { return $this->roomModel->where('status', 'available')->countAllResults(); }),
                        'pending_drafts' => $pendingDrafts
                    ]);

                case 'program_chair':
                    $semester = $this->request->getGet('semester') ?? 'First Semester';
                    $schoolYear = $this->request->getGet('school_year') ?? default_school_year();
                    return view('dashboard/program_chair', [
                        'title' => 'Program Chair Dashboard',
                        'user_email' => $user['email'] ?? null,
                        'total_sections' => $this->safeCount(function() { return $this->sectionModel->countAllResults(); }),
                        'active_schedules' => $this->safeCount(function() { return $this->scheduleModel->where('status', 'active')->countAllResults(); }),
                    ]);

                default:
                    // Allow filtering active schedules by semester/school_year via GET
                    $semester = $this->request->getGet('semester') ?? null;
                    $schoolYear = $this->request->getGet('school_year') ?? null;

                    // Fetch available school years that have schedules
                    $yearsRaw = $this->scheduleModel->select('school_year')
                                        ->distinct()
                                        ->orderBy('school_year', 'DESC')
                                        ->findAll();
                    $available_years = array_column($yearsRaw, 'school_year');

                    // If no school year selected, pick the first available or default
                    if (empty($schoolYear)) {
                        $schoolYear = !empty($available_years) ? $available_years[0] : default_school_year();
                    }

                    // Fetch semesters available for the selected school year
                    $semestersRaw = $this->scheduleModel->select('semester')
                                        ->where('school_year', $schoolYear)
                                        ->distinct()
                                        ->orderBy('semester')
                                        ->findAll();
                    $available_semesters = array_column($semestersRaw, 'semester');

                    // If no semester selected, choose first available or default
                    if (empty($semester)) {
                        $semester = !empty($available_semesters) ? $available_semesters[0] : 'First Semester';
                    }

                    // Count active schedules optionally filtered
                    $activeCountFn = function() use ($semester, $schoolYear) {
                        return $this->scheduleModel
                            ->where('status', 'active')
                            ->where('semester', $semester)
                            ->where('school_year', $schoolYear)
                            ->countAllResults();
                    };

                    $data = [
                        'title' => 'AI Schedule Management Dashboard',
                        'total_teachers' => $this->safeCount(function() { return $this->teacherModel->where('status', 'active')->countAllResults(); }),
                        'total_subjects' => $this->safeCount(function() { return $this->subjectModel->countAllResults(); }),
                        'total_rooms' => $this->safeCount(function() { return $this->roomModel->where('status', 'available')->countAllResults(); }),
                        'total_sections' => $this->safeCount(function() { return $this->sectionModel->countAllResults(); }),
                        'available_years' => $available_years,
                        'available_semesters' => $available_semesters,
                        'selected_semester' => $semester,
                        'selected_school_year' => $schoolYear,
                        'active_schedules' => $this->safeCount($activeCountFn),
                        'ai_generated_schedules' => $this->safeCount(function() { return $this->scheduleModel->where('ai_generated', 1)->countAllResults(); })
                    ];

                    return view('dashboard', $data);
            }
        }

        // If user not logged in, show generic dashboard
        $data = [
            'title' => 'AI Schedule Management Dashboard',
            'total_teachers' => $this->safeCount(function() { return $this->teacherModel->where('status', 'active')->countAllResults(); }),
            'total_subjects' => $this->safeCount(function() { return $this->subjectModel->countAllResults(); }),
            'total_rooms' => $this->safeCount(function() { return $this->roomModel->where('status', 'available')->countAllResults(); }),
            'total_sections' => $this->safeCount(function() { return $this->sectionModel->countAllResults(); }),
            'active_schedules' => $this->safeCount(function() { return $this->scheduleModel->where('status', 'active')->countAllResults(); }),
            'ai_generated_schedules' => $this->safeCount(function() { return $this->scheduleModel->where('ai_generated', 1)->countAllResults(); })
        ];

        return view('dashboard', $data);
    }

    public function generateSchedule()
    {
        // Debug logging
        log_message('info', 'generateSchedule called - Method: ' . $this->request->getMethod());
        
        if (strtolower($this->request->getMethod()) === 'post') {
            $semester = $this->request->getPost('semester');
            $schoolYear = $this->request->getPost('school_year');
            
            log_message('info', 'POST received - Semester: ' . $semester . ', Year: ' . $schoolYear);

            try {
                // Ensure PHP won't timeout while waiting for the scheduler
                if (function_exists('set_time_limit')) {
                    @set_time_limit(0);
                }
                @ini_set('max_execution_time', '0');

                $aiScheduler = new AIScheduler();
                // Run synchronously so clicking Generate populates DB immediately
                $result = $aiScheduler->generateSchedule($semester, $schoolYear, [], true);

                log_message('info', 'AI Result - Success: ' . ($result['success'] ? '1' : '0') . ', Generated: ' . ($result['total_generated'] ?? 0));

                // If started in background, inform user and return to drafts page
                if (!empty($result['message']) && $result['success'] && empty($result['total_generated'])) {
                    $info = $result['message'] . ' Draft schedules will appear in the Drafts page when ready.';
                    if (!empty($result['status_file'])) {
                        $info .= ' Status file: ' . $result['status_file'];
                    }
                    if (!empty($result['log_file'])) {
                        $info .= ' Log file: ' . $result['log_file'];
                    }
                    return redirect()->to('/dashboard/drafts?semester=' . urlencode($semester) . '&school_year=' . urlencode($schoolYear))
                        ->with('info', $info);
                }

                if ($result['success'] && (!empty($result['total_generated']) && $result['total_generated'] > 0)) {
                    $message = "Successfully generated {$result['total_generated']} draft schedules using AI!";
                    if (!empty($result['errors'])) {
                        $message .= " (with " . count($result['errors']) . " errors)";
                    }
                    return redirect()->to('/dashboard/drafts?semester=' . urlencode($semester) . '&school_year=' . urlencode($schoolYear))
                        ->with('success', $message);
                }

                $errorMsg = 'Failed to generate schedules. ';
                if (!empty($result['errors'])) {
                    $errorMsg .= 'Errors: ' . implode(' | ', array_slice($result['errors'], 0, 3));
                }
                log_message('error', 'Generation failed: ' . $errorMsg);
                return redirect()->back()->with('error', $errorMsg);
            } catch (\Exception $e) {
                log_message('error', 'Exception in generateSchedule: ' . $e->getMessage());
                return redirect()->back()->with('error', 'Exception: ' . $e->getMessage());
            }
        }

        log_message('info', 'Showing generate form');

        // Load latest ML training status if present so the UI can show persistent info
        $mlStatus = null;
        try {
            $statusPath = WRITEPATH . 'ml_training_status.json';
            if (is_file($statusPath)) {
                $contents = file_get_contents($statusPath);
                $mlStatus = json_decode($contents, true) ?: null;
            }
        } catch (\Throwable $e) {
            log_message('error', 'Failed to read ML training status: ' . $e->getMessage());
        }

        $data = ['title' => 'Generate AI Schedule', 'ml_status' => $mlStatus];
        return view('generate_schedule', $data);
    }

    /**
     * Trigger ML training from the web UI. Runs `ml_scheduler.py train` using the project's venv python.
     * Accessible to admin and program_chair only.
     */
    public function trainModel()
    {
        $user = $this->currentUser;
        if (!$user || !in_array($user['role'], ['admin', 'program_chair'])) {
            return redirect()->back()->with('error', 'Unauthorized: insufficient permissions to train model.');
        }

        if (strtolower($this->request->getMethod()) !== 'post') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        // Build command using project venv if available
        $projectRoot = realpath(__DIR__ . '/../../');
        $venvPython = $projectRoot . DIRECTORY_SEPARATOR . '.venv' . DIRECTORY_SEPARATOR . 'Scripts' . DIRECTORY_SEPARATOR . 'python.exe';
        $pythonCmd = is_file($venvPython) ? $venvPython : 'python';
        $scriptPath = $projectRoot . DIRECTORY_SEPARATOR . 'ml_scheduler.py';

        $cmd = escapeshellarg($pythonCmd) . ' ' . escapeshellarg($scriptPath) . ' train 2>&1';

        try {
            log_message('info', 'Dashboard::trainModel executing: ' . $cmd);
            $output = shell_exec($cmd);
            log_message('info', 'Dashboard::trainModel output: ' . substr($output, 0, 2000));

            // Try to parse last JSON line for summary info
            $lines = preg_split('/\r?\n/', trim($output));
            $lastJson = null;
            for ($i = count($lines) - 1; $i >= 0; $i--) {
                $line = trim($lines[$i]);
                if (strlen($line) && ($line[0] === '{' || $line[0] === '[')) {
                    $lastJson = $line;
                    break;
                }
            }

            $message = 'Training finished.';
            $accuracy = null;
            $files = [];
            if ($lastJson) {
                $decoded = json_decode($lastJson, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    if (!empty($decoded['success']) && isset($decoded['accuracy'])) {
                        $accuracy = is_numeric($decoded['accuracy']) ? (float)$decoded['accuracy'] : null;
                        $message = "Model trained successfully.";
                    }
                    if (!empty($decoded['files'])) {
                        $files = (array)$decoded['files'];
                    }
                    if (!empty($decoded['message'])) {
                        $message = $decoded['message'];
                    }
                }
            }

            $trainedAt = date('c');

            // Persist training metadata so UI can show latest status across reloads
            try {
                $status = [
                    'success' => true,
                    'message' => $message,
                    'accuracy' => $accuracy,
                    'files' => $files,
                    'trained_at' => $trainedAt,
                    'rows' => isset($decoded['rows']) ? $decoded['rows'] : null
                ];
                $statusPath = WRITEPATH . 'ml_training_status.json';
                @file_put_contents($statusPath, json_encode($status, JSON_PRETTY_PRINT));

                // If an automated evaluation report exists, attach CV and test accuracies
                $evalPath = WRITEPATH . 'ml_evaluation_report.json';
                if (is_file($evalPath)) {
                    try {
                        $evalContents = file_get_contents($evalPath);
                        $eval = json_decode($evalContents, true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            if (isset($eval['cv_mean_accuracy'])) {
                                $status['cv_mean'] = $eval['cv_mean_accuracy'];
                            } elseif (isset($eval['cv_mean'])) {
                                $status['cv_mean'] = $eval['cv_mean'];
                            }
                            if (isset($eval['test_accuracy'])) {
                                $status['test_accuracy'] = $eval['test_accuracy'];
                            }
                        }
                        // write back enriched status
                        @file_put_contents($statusPath, json_encode($status, JSON_PRETTY_PRINT));
                    } catch (\Throwable $e) {
                        log_message('error', 'Failed to read evaluation report: ' . $e->getMessage());
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'Failed to persist ML training status: ' . $e->getMessage());
            }

            // If AJAX request, return JSON payload so the UI can update in-place
            if ($this->request->isAJAX()) {
                $resp = [
                    'success' => true,
                    'message' => $message,
                    'accuracy' => $accuracy,
                    'files' => $files,
                    'trained_at' => $trainedAt,
                    'raw_output' => substr($output, 0, 8000)
                ];

                return $this->response->setJSON($resp);
            }

            // Non-AJAX: redirect back with flash message
            if (!is_null($accuracy)) {
                $flash = "Model trained successfully: accuracy=" . round($accuracy * 100, 2) . "%";
            } else {
                $flash = $message;
            }

            return redirect()->to('/dashboard')->with('success', $flash);
        } catch (\Throwable $e) {
            log_message('error', 'trainModel failed: ' . $e->getMessage());
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => 'Failed to run training: ' . $e->getMessage()]);
            }
            return redirect()->back()->with('error', 'Failed to run training: ' . $e->getMessage());
        }
    }
    
    public function testGenerate()
    {
        // Test endpoint to debug
        helper('school_year');
        $aiScheduler = new AIScheduler();
        $result = $aiScheduler->generateSchedule('First Semester', default_school_year());
        
        echo "<h1>Test Generate Result</h1>";
        echo "<pre>";
        print_r($result);
        echo "</pre>";
        
        // Check database
        $count = $this->scheduleModel->where('status', 'draft')->countAllResults();
        echo "<h2>Database: $count draft schedules</h2>";
    }
    
    public function viewDrafts()
    {
        $semester = $this->request->getGet('semester') ?? 'First Semester';
        $schoolYear = $this->request->getGet('school_year') ?? default_school_year();
        
        $drafts = $this->draftScheduleModel->getDraftSchedulesWithDetails($semester, $schoolYear);
        
        $data = [
            'title' => 'Draft Schedules',
            'drafts' => $drafts,
            'semester' => $semester,
            'school_year' => $schoolYear,
            'total_drafts' => count($drafts)
        ];
        
        return view('draft_schedules', $data);
    }
    
    public function activateDrafts()
    {
        log_message('info', '=== activateDrafts START ===');
        log_message('info', 'Request Method: ' . $this->request->getMethod());
        log_message('info', 'Request URI: ' . $this->request->getUri());
        log_message('info', 'POST data: ' . json_encode($this->request->getPost()));
        
        $user = $this->currentUser;
        if (!$user || !in_array($user['role'], ['admin', 'program_chair'])) {
            return redirect()->back()->with('error', 'Unauthorized: insufficient permissions to activate drafts.');
        }

        if (strtolower($this->request->getMethod()) !== 'post') {
            log_message('error', 'activateDrafts: Invalid request method - ' . $this->request->getMethod());
            return redirect()->back()->with('error', 'Invalid request method: ' . $this->request->getMethod());
        }
        
        $semester = $this->request->getPost('semester');
        $schoolYear = $this->request->getPost('school_year');
        
        log_message('info', 'activateDrafts: Semester=' . $semester . ', Year=' . $schoolYear);
        
        if (!$semester || !$schoolYear) {
            return redirect()->back()->with('error', 'Missing semester or school year');
        }
        
        try {
            $moved = $this->draftScheduleModel->moveToSchedules($semester, $schoolYear);
            
            log_message('info', 'activateDrafts: Moved ' . $moved . ' schedules');
            
            if ($moved > 0) {
                return redirect()->to('/schedules')
                    ->with('success', "Successfully activated $moved schedules!");
            } else {
                return redirect()->back()->with('error', 'No draft schedules found to activate');
            }
        } catch (\Exception $e) {
            log_message('error', 'Error activating drafts: ' . $e->getMessage());
            log_message('error', 'Stack trace: ' . $e->getTraceAsString());
            return redirect()->back()->with('error', 'Failed to activate drafts: ' . $e->getMessage());
        }
    }
    
    public function deleteDrafts()
    {
        log_message('info', 'deleteDrafts called');
        
        $user = $this->currentUser;
        if (!$user || $user['role'] !== 'admin') {
            return redirect()->back()->with('error', 'Unauthorized: only admin can delete drafts.');
        }

        if (strtolower($this->request->getMethod()) !== 'post') {
            log_message('error', 'deleteDrafts: Invalid request method - ' . $this->request->getMethod());
            return redirect()->back()->with('error', 'Invalid request method');
        }
        
        $semester = $this->request->getPost('semester');
        $schoolYear = $this->request->getPost('school_year');
        
        log_message('info', 'deleteDrafts: Semester=' . $semester . ', Year=' . $schoolYear);
        
        try {
            $deleted = $this->draftScheduleModel->deleteAllDrafts($semester, $schoolYear);
            
            log_message('info', 'deleteDrafts: Deleted ' . $deleted . ' schedules');
            
            if ($deleted > 0) {
                return redirect()->to('/dashboard/generate')
                    ->with('success', "Successfully deleted $deleted draft schedules");
            } else {
                return redirect()->back()->with('error', 'No draft schedules found to delete');
            }
        } catch (\Exception $e) {
            log_message('error', 'Error deleting drafts: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to delete drafts: ' . $e->getMessage());
        }
    }
}
