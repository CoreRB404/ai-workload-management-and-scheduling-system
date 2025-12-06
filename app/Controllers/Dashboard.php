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
    }

    public function index()
    {
        $data = [
            'title' => 'AI Schedule Management Dashboard',
            'total_teachers' => $this->teacherModel->where('status', 'active')->countAllResults(),
            'total_subjects' => $this->subjectModel->countAllResults(),
            'total_rooms' => $this->roomModel->where('status', 'available')->countAllResults(),
            'total_sections' => $this->sectionModel->countAllResults(),
            'active_schedules' => $this->scheduleModel->where('status', 'active')->countAllResults(),
            'ai_generated_schedules' => $this->scheduleModel->where('ai_generated', 1)->countAllResults()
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
                $aiScheduler = new AIScheduler();
                $result = $aiScheduler->generateSchedule($semester, $schoolYear);
                
                log_message('info', 'AI Result - Success: ' . $result['success'] . ', Generated: ' . $result['total_generated']);

                if ($result['success'] && $result['total_generated'] > 0) {
                    $message = "Successfully generated {$result['total_generated']} draft schedules using AI!";
                    if (!empty($result['errors'])) {
                        $message .= " (with " . count($result['errors']) . " errors)";
                    }
                    return redirect()->to('/dashboard/drafts?semester=' . urlencode($semester) . '&school_year=' . urlencode($schoolYear))
                        ->with('success', $message);
                } else {
                    $errorMsg = 'Failed to generate schedules. ';
                    if (!empty($result['errors'])) {
                        $errorMsg .= 'Errors: ' . implode(' | ', array_slice($result['errors'], 0, 3));
                    }
                    log_message('error', 'Generation failed: ' . $errorMsg);
                    return redirect()->back()->with('error', $errorMsg);
                }
            } catch (\Exception $e) {
                log_message('error', 'Exception in generateSchedule: ' . $e->getMessage());
                return redirect()->back()->with('error', 'Exception: ' . $e->getMessage());
            }
        }

        log_message('info', 'Showing generate form');
        $data = ['title' => 'Generate AI Schedule'];
        return view('generate_schedule', $data);
    }
    
    public function testGenerate()
    {
        // Test endpoint to debug
        $aiScheduler = new AIScheduler();
        $result = $aiScheduler->generateSchedule('First Semester', '2024-2025');
        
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
        $schoolYear = $this->request->getGet('school_year') ?? '2024-2025';
        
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
