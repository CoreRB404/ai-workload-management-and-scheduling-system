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
    
    /**
     * Generate schedule. By default starts the ML script asynchronously
     * to avoid web-request timeouts. Pass $blocking = true to run synchronously.
     *
     * @param string $semester
     * @param string $schoolYear
     * @param array $sections
     * @param bool $blocking
     * @return array
     */
    public function generateSchedule($semester, $schoolYear, $sections = [], $blocking = false)
    {
        $scriptPath = ROOTPATH . 'ml_scheduler.py';
        $python = $this->pythonPath ?: 'python';
        $args = sprintf('generate %s %s', escapeshellarg($semester), escapeshellarg($schoolYear));

        if ($blocking) {
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }

            $command = sprintf('%s %s %s 2>&1', $python, escapeshellarg($scriptPath), $args);
            log_message('info', 'AI Scheduler Command (sync): ' . $command);
            exec($command, $output, $returnCode);
            log_message('info', 'Python script completed with return code: ' . $returnCode);
            log_message('info', 'Python output: ' . implode("\n", $output));
        } else {
            $isWindows = stripos(PHP_OS, 'WIN') === 0;

            // Prepare safe args and log/status paths
            $argSemester = escapeshellarg($semester);
            $argYear = escapeshellarg($schoolYear);
            $argsSafe = 'generate ' . $argSemester . ' ' . $argYear;

            $logPath = WRITEPATH . 'ml_scheduler_run.log';
            $statusPath = WRITEPATH . 'ml_generation_status.json';

            // Ensure writable directory exists (WRITEPATH should point to writable folder)
            if (!is_dir(dirname($logPath))) {
                @mkdir(dirname($logPath), 0777, true);
            }

            if ($isWindows) {
                // Use cmd /C to allow redirection on Windows. Quote arguments properly.
                $pythonEsc = escapeshellarg($python);
                $scriptEsc = escapeshellarg($scriptPath);
                $logEsc = escapeshellarg($logPath);

                $cmdInside = $pythonEsc . ' ' . $scriptEsc . ' ' . $argSemester . ' ' . $argYear . ' > ' . $logEsc . ' 2>&1';
                // start a detached cmd that runs the python command and redirects output
                $bgCommand = 'start "" /B cmd /C ' . $cmdInside;

                @pclose(@popen($bgCommand, 'r'));
                log_message('info', 'AI Scheduler started in background (Windows): ' . $bgCommand);
            } else {
                // POSIX background execution with output redirected to log
                $pythonEsc = escapeshellarg($python);
                $scriptEsc = escapeshellarg($scriptPath);
                $logEsc = escapeshellarg($logPath);

                $bgCommand = sprintf('%s %s %s > %s 2>&1 &', $pythonEsc, $scriptEsc, $argsSafe, $logEsc);
                @exec($bgCommand);
                log_message('info', 'AI Scheduler started in background (POSIX): ' . $bgCommand);
            }

            // Write a simple JSON status file so the UI can show a generation-in-progress state
            $status = [
                'success' => true,
                'message' => 'AI schedule generation started in background',
                'started_at' => date('c'),
                'log' => $logPath
            ];

            @file_put_contents($statusPath, json_encode($status, JSON_PRETTY_PRINT));

            return [
                'success' => true,
                'message' => 'AI schedule generation started in background',
                'schedules' => [],
                'total_generated' => 0,
                'errors' => [],
                'statistics' => [],
                'status_file' => $statusPath,
                'log_file' => $logPath
            ];
        }
        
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
