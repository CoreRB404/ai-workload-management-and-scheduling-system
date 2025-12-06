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

        $data = [
            'title' => 'Schedules',
            'schedules' => $this->scheduleModel->getSchedulesBySemester($semester, $schoolYear, $status),
            'semester' => $semester,
            'school_year' => $schoolYear,
            'status' => $status
        ];

        return view('schedules/index', $data);
    }

    public function create()
    {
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
            'teachers' => $teacherModel->getActiveTeachers(),
            'subjects' => $subjectModel->findAll(),
            'rooms' => $roomModel->getAvailableRooms(),
            'sections' => $sectionModel->findAll()
        ];

        return view('schedules/create', $data);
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

    public function delete($id)
    {
        if ($this->scheduleModel->delete($id)) {
            return redirect()->to('/schedules')->with('success', 'Schedule deleted successfully!');
        } else {
            return redirect()->to('/schedules')->with('error', 'Failed to delete schedule');
        }
    }

    public function activate()
    {
        $semester = $this->request->getPost('semester');
        $schoolYear = $this->request->getPost('school_year');

        if ($this->scheduleModel->activateDraftSchedules($semester, $schoolYear)) {
            return redirect()->to('/schedules')->with('success', 'Draft schedules activated successfully!');
        } else {
            return redirect()->to('/schedules')->with('error', 'Failed to activate schedules');
        }
    }

    public function optimize()
    {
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

        $schedules = $this->scheduleModel->getSchedulesBySemester($semester, $schoolYear, 'active');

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
}
