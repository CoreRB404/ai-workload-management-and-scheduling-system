<?php

namespace App\Libraries;

use App\Models\ScheduleModel;
use App\Models\DraftScheduleModel;
use App\Models\TeacherModel;
use App\Models\SubjectModel;
use App\Models\RoomModel;
use App\Models\SectionModel;
use App\Models\HistoricalScheduleModel;

class AIScheduler
{
    protected $scheduleModel;
    protected $draftScheduleModel;
    protected $pythonPath = 'python'; // Change to full path if needed: 'C:\\Python312\\python.exe'
    
    public function __construct()
    {
        $this->scheduleModel = new ScheduleModel();
        $this->draftScheduleModel = new DraftScheduleModel();
    }
    
    public function generateSchedule($semester, $schoolYear, $sections = [])
    {
        $scriptPath = ROOTPATH . 'ml_scheduler.py';
        $command = sprintf('python "%s" generate "%s" "%s" 2>&1', $scriptPath, $semester, $schoolYear);
        
        log_message('info', 'AI Scheduler Command (sync): ' . $command);
        
        // Execute synchronously and wait for completion
        exec($command, $output, $returnCode);
        
        log_message('info', 'Python script completed with return code: ' . $returnCode);
        log_message('info', 'Python output: ' . implode("\n", $output));
        
        // Check draft_schedules table to see if schedules were created
        $count = $this->draftScheduleModel
            ->where('semester', $semester)
            ->where('school_year', $schoolYear)
            ->where('ai_generated', 1)
            ->countAllResults();
        
        if ($count > 0) {
            log_message('info', 'Found ' . $count . ' AI-generated draft schedules in database');
            
            // Get the schedules we just created
            $schedules = $this->draftScheduleModel
                ->where('semester', $semester)
                ->where('school_year', $schoolYear)
                ->where('ai_generated', 1)
                ->findAll();
            
            return [
                'success' => true,
                'schedules' => $schedules,
                'total_generated' => $count,
                'errors' => [],
                'statistics' => $this->getStatistics($schedules)
            ];
        }
        
        log_message('error', 'No schedules found in draft_schedules table after generation');
        return [
            'success' => false,
            'errors' => ['No schedules were generated. Check Python script output.'],
            'schedules' => [],
            'total_generated' => 0,
            'statistics' => []
        ];
    }
    
    protected function getStatistics($schedules)
    {
        return [
            'total_schedules' => count($schedules),
            'teachers_utilized' => count(array_unique(array_column($schedules, 'teacher_id'))),
            'rooms_utilized' => count(array_unique(array_column($schedules, 'room_id'))),
            'sections_scheduled' => count(array_unique(array_column($schedules, 'section_id'))),
            'avg_confidence' => count($schedules) > 0 ? 
                round(array_sum(array_column($schedules, 'confidence_score')) / count($schedules), 2) : 0
        ];
    }
    
    public function optimizeSchedule($schedules)
    {
        return [
            'success' => true,
            'optimized' => $schedules,
            'improvements' => []
        ];
    }
    
    public function trainModel()
    {
        $scriptPath = ROOTPATH . 'ml_scheduler.py';
        $command = sprintf('%s "%s" train 2>&1', $this->pythonPath, $scriptPath);
        
        $output = shell_exec($command);
        $result = json_decode($output, true);
        
        return $result ?? ['success' => false, 'message' => 'Failed to train model'];
    }
}
