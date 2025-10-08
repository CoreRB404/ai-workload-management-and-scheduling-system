<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\TeacherModel;
use App\Models\ClassModel;
use App\Models\RoomModel;
use App\Models\ScheduleModel;
use App\Models\SectionModel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AdminController extends BaseController
{
    protected $userModel;
    protected $teacherModel;
    protected $classModel;
    protected $roomModel;
    protected $scheduleModel;
    protected $sectionModel;

    /**
     * Automatically balance the workload among teachers by reassigning classes.
     * After balancing, redirects back to the schedule generation page with a success message.
     */
    public function balanceTeacherWorkload()
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;

        // Check if this is a confirmed balance request
        if ($this->request->getMethod() === 'POST' && $this->request->getPost('confirm_balance') !== '1') {
            session()->setFlashdata('error', 'Balance workload must be confirmed first.');
            return redirect()->to('/admin/generate-schedule');
        }

        $teacherModel = new \App\Models\TeacherModel();
        $scheduleModel = new \App\Models\ScheduleModel();

        // Get all teachers and existing schedules
        $teachers = $teacherModel->findAll();
        $schedules = $scheduleModel->findAll();

        $numTeachers = count($teachers);
        $numSchedules = count($schedules);
        
        if ($numTeachers === 0) {
            session()->setFlashdata('error', 'No teachers found.');
            return redirect()->to('/admin/generate-schedule');
        }
        
        if ($numSchedules === 0) {
            session()->setFlashdata('error', 'No schedules found to balance.');
            return redirect()->to('/admin/generate-schedule');
        }

        // Redistribute teachers across existing schedules in round-robin fashion
        $teacherIndex = 0;
        foreach ($schedules as $schedule) {
            $teacherId = $teachers[$teacherIndex]['teacher_id'];
            
            // Update only the teacher_id, preserve all other schedule details
            $scheduleModel->update($schedule['schedule_id'], [
                'teacher_id' => $teacherId
            ]);
            
            $teacherIndex = ($teacherIndex + 1) % $numTeachers;
        }

        session()->setFlashdata('success', "Workload balanced successfully! {$numSchedules} schedules redistributed among {$numTeachers} teachers.");
        return redirect()->to('/admin/generate-schedule');
    }

    /**
     * Preview what will happen during workload balancing
     */
    public function balanceWorkloadPreview()
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;

        $teacherModel = new \App\Models\TeacherModel();
        $scheduleModel = new \App\Models\ScheduleModel();

        $teachers = $teacherModel->findAll();
        $schedules = $scheduleModel->select('schedules.*, classes.class_name, 
                                           t1.name as current_teacher_name')
                                  ->join('classes', 'classes.class_id = schedules.class_id')
                                  ->join('teachers t1', 't1.teacher_id = schedules.teacher_id')
                                  ->findAll();

        $numTeachers = count($teachers);
        $changes = [];
        
        if ($numTeachers > 0 && count($schedules) > 0) {
            // Simulate the redistribution
            $teacherIndex = 0;
            foreach ($schedules as $schedule) {
                $newTeacher = $teachers[$teacherIndex];
                
                // Only track if this is actually a change
                if ($schedule['teacher_id'] != $newTeacher['teacher_id']) {
                    $changes[] = [
                        'class_name' => $schedule['class_name'],
                        'from_teacher' => $schedule['current_teacher_name'],
                        'to_teacher' => $newTeacher['name'],
                        'reason' => 'Workload balancing'
                    ];
                }
                
                $teacherIndex = ($teacherIndex + 1) % $numTeachers;
            }
        }

        $summary = count($changes) > 0 
            ? "Each teacher will have approximately " . ceil(count($schedules) / $numTeachers) . " classes assigned."
            : "All teachers already have balanced workloads.";

        return $this->response->setJSON([
            'changes' => $changes,
            'summary' => $summary,
            'total_changes' => count($changes)
        ]);
    }

    // --- ADD TEACHER ---
    public function addTeacher()
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;

        if ($this->request->getMethod() === 'POST') {
            $userRules = [
                'name' => 'required|min_length[3]|max_length[100]',
                'email' => 'required|valid_email|is_unique[users.email]',
                'password' => 'required|min_length[6]'
            ];
            $teacherRules = [
                'specialization' => 'permit_empty|max_length[100]',
                'max_hours_per_week' => 'permit_empty|integer|greater_than[0]'
            ];
            if (!$this->validate(array_merge($userRules, $teacherRules))) {
                return view('admin/add_teacher', ['validation' => $this->validator, 'showSidebar' => true]);
            }
            $userData = [
                'name' => $this->request->getPost('name'),
                'email' => $this->request->getPost('email'),
                'password' => $this->userModel->hashPassword($this->request->getPost('password')),
                'role' => 'teacher'
            ];
            $userId = $this->userModel->insert($userData);
            if ($userId) {
                $teacherData = [
                    'user_id' => $userId,
                    'specialization' => $this->request->getPost('specialization'),
                    'max_hours_per_week' => $this->request->getPost('max_hours_per_week') ?: 20,
                    'availability' => $this->request->getPost('availability')
                ];
                if ($this->teacherModel->insert($teacherData)) {
                    session()->setFlashdata('success', 'Teacher added successfully!');
                    return redirect()->to('/admin/teachers');
                }
            }
            session()->setFlashdata('error', 'Failed to add teacher. Please try again.');
        }
        return view('admin/add_teacher', ['showSidebar' => true]);
    }

    // --- ADD CLASS ---
    public function addClass()
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;
        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'class_name' => 'required|min_length[3]|max_length[100]',
                'subject' => 'required|min_length[3]|max_length[100]',
                'hours_per_week' => 'required|integer|greater_than[0]'
            ];
            if (!$this->validate($rules)) {
                return view('admin/add_class', ['validation' => $this->validator, 'showSidebar' => true]);
            }
            $classData = [
                'class_name' => $this->request->getPost('class_name'),
                'subject' => $this->request->getPost('subject'),
                'hours_per_week' => $this->request->getPost('hours_per_week'),
                'preferred_time' => $this->request->getPost('preferred_time')
            ];
            if ($this->classModel->insert($classData)) {
                session()->setFlashdata('success', 'Class added successfully!');
                return redirect()->to('/admin/classes');
            }
            session()->setFlashdata('error', 'Failed to add class. Please try again.');
        }
        return view('admin/add_class', ['showSidebar' => true]);
    }

    // --- ADD ROOM ---
    public function addRoom()
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;
        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'room_name' => 'required|min_length[2]|max_length[50]',
                'capacity' => 'required|integer|greater_than[0]',
                'type' => 'required|in_list[classroom,lab,hall]'
            ];
            if (!$this->validate($rules)) {
                return view('admin/add_room', ['validation' => $this->validator, 'showSidebar' => true]);
            }
            $roomData = [
                'room_name' => $this->request->getPost('room_name'),
                'capacity' => $this->request->getPost('capacity'),
                'type' => $this->request->getPost('type')
            ];
            if ($this->roomModel->insert($roomData)) {
                session()->setFlashdata('success', 'Room added successfully!');
                return redirect()->to('/admin/rooms');
            }
            session()->setFlashdata('error', 'Failed to add room. Please try again.');
        }
        return view('admin/add_room', ['showSidebar' => true]);
    }
    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->teacherModel = new TeacherModel();
        $this->classModel = new ClassModel();
        $this->roomModel = new RoomModel();
        $this->scheduleModel = new ScheduleModel();
        $this->sectionModel = new SectionModel();
    }
    // Admin Dashboard
    public function dashboard()
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;

        $data = [
            'title' => 'Admin Dashboard',
            'showSidebar' => true,
            'stats' => [
                'total_teachers' => $this->teacherModel->countAllResults(),
                'total_classes' => $this->classModel->countAllResults(),
                'total_rooms' => $this->roomModel->countAllResults(),
                'total_schedules' => $this->scheduleModel->countAllResults()
            ],
            'schedule_stats' => $this->scheduleModel->getScheduleStatistics(),
            'recent_schedules' => $this->scheduleModel->getCompleteSchedule(),
            'unscheduled_classes' => $this->classModel->getUnscheduledClasses()
        ];
        return view('admin/dashboard', $data);
    }

    // Teachers List
    public function teachers()
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;
        $data = [
            'title' => 'Manage Teachers',
            'showSidebar' => true,
            'teachers' => $this->teacherModel->getAllTeachersWithUsers()
        ];
        return view('admin/teachers', $data);
    }

    // Classes List
    public function classes()
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;
        
        $data = [
            'title' => 'Manage Classes',
            'showSidebar' => true,
            'classes' => $this->classModel->getClassesWithSchedules()
        ];
        return view('admin/classes', $data);
    }

    // Rooms List
    public function rooms()
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;
        $data = [
            'title' => 'Manage Rooms',
            'showSidebar' => true,
            'rooms' => $this->roomModel->getRoomUtilization()
        ];
        return view('admin/rooms', $data);
    }
    public function editTeacher($teacherId)
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;

        $teacher = $this->teacherModel->find($teacherId);
        if (!$teacher) {
            session()->setFlashdata('error', 'Teacher not found.');
            return redirect()->to('/admin/teachers');
        }
        $user = $this->userModel->find($teacher['user_id']);

        if ($this->request->getMethod() === 'POST') {
            $userRules = [
                'name' => 'required|min_length[3]|max_length[100]',
                'email' => 'required|valid_email',
            ];
            $teacherRules = [
                'specialization' => 'permit_empty|max_length[100]',
                'max_hours_per_week' => 'permit_empty|integer|greater_than[0]'
            ];
            if (!$this->validate(array_merge($userRules, $teacherRules))) {
                return view('admin/edit_teacher', [
                    'validation' => $this->validator,
                    'teacher' => $teacher,
                    'user' => $user,
                    'showSidebar' => true
                ]);
            }
            $userData = [
                'name' => $this->request->getPost('name'),
                'email' => $this->request->getPost('email'),
            ];
            $this->userModel->update($user['user_id'], $userData);
            $teacherData = [
                'specialization' => $this->request->getPost('specialization'),
                'max_hours_per_week' => $this->request->getPost('max_hours_per_week'),
                'availability' => $this->request->getPost('availability')
            ];
            $this->teacherModel->update($teacherId, $teacherData);
            session()->setFlashdata('success', 'Teacher updated successfully!');
            return redirect()->to('/admin/teachers');
        }
        return view('admin/edit_teacher', [
            'teacher' => $teacher,
            'user' => $user,
            'showSidebar' => true
        ]);
    }

    public function deleteTeacher($teacherId)
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;
        $teacher = $this->teacherModel->find($teacherId);
        if ($teacher) {
            $this->teacherModel->delete($teacherId);
            $this->userModel->delete($teacher['user_id']);
            session()->setFlashdata('success', 'Teacher deleted successfully!');
        } else {
            session()->setFlashdata('error', 'Teacher not found.');
        }
        return redirect()->to('/admin/teachers');
    }

    // --- CLASS CRUD ---
    public function editClass($classId)
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;
        $class = $this->classModel->find($classId);
        if (!$class) {
            session()->setFlashdata('error', 'Class not found.');
            return redirect()->to('/admin/classes');
        }
        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'class_name' => 'required|min_length[3]|max_length[100]',
                'subject' => 'required|min_length[3]|max_length[100]',
                'hours_per_week' => 'required|integer|greater_than[0]'
            ];
            if (!$this->validate($rules)) {
                return view('admin/edit_class', [
                    'validation' => $this->validator,
                    'class' => $class,
                    'showSidebar' => true
                ]);
            }
            $classData = [
                'class_name' => $this->request->getPost('class_name'),
                'subject' => $this->request->getPost('subject'),
                'hours_per_week' => $this->request->getPost('hours_per_week'),
                'preferred_time' => $this->request->getPost('preferred_time')
            ];
            $this->classModel->update($classId, $classData);
            session()->setFlashdata('success', 'Class updated successfully!');
            return redirect()->to('/admin/classes');
        }
        return view('admin/edit_class', [
            'class' => $class,
            'showSidebar' => true
        ]);
    }

    public function deleteClass($classId)
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;
        $class = $this->classModel->find($classId);
        if ($class) {
            $this->classModel->delete($classId);
            session()->setFlashdata('success', 'Class deleted successfully!');
        } else {
            session()->setFlashdata('error', 'Class not found.');
        }
        return redirect()->to('/admin/classes');
    }

    // --- ROOM CRUD ---
    public function editRoom($roomId)
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;
        $room = $this->roomModel->find($roomId);
        if (!$room) {
            session()->setFlashdata('error', 'Room not found.');
            return redirect()->to('/admin/rooms');
        }
        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'room_name' => 'required|min_length[2]|max_length[50]',
                'capacity' => 'required|integer|greater_than[0]',
                'type' => 'required|in_list[classroom,lab,hall]'
            ];
            if (!$this->validate($rules)) {
                return view('admin/edit_room', [
                    'validation' => $this->validator,
                    'room' => $room,
                    'showSidebar' => true
                ]);
            }
            $roomData = [
                'room_name' => $this->request->getPost('room_name'),
                'capacity' => $this->request->getPost('capacity'),
                'type' => $this->request->getPost('type')
            ];
            $this->roomModel->update($roomId, $roomData);
            session()->setFlashdata('success', 'Room updated successfully!');
            return redirect()->to('/admin/rooms');
        }
        return view('admin/edit_room', [
            'room' => $room,
            'showSidebar' => true
        ]);
    }

    public function deleteRoom($roomId)
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;
        $room = $this->roomModel->find($roomId);
        if ($room) {
            $this->roomModel->delete($roomId);
            session()->setFlashdata('success', 'Room deleted successfully!');
        } else {
            session()->setFlashdata('error', 'Room not found.');
        }
        return redirect()->to('/admin/rooms');
    }

    // --- SCHEDULE CRUD ---
    public function addSchedule()
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;
        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'class_id' => 'required|integer',
                'teacher_id' => 'required|integer',
                'room_id' => 'required|integer',
                'day_of_week' => 'required',
                'time_slot' => 'required'
            ];
            if (!$this->validate($rules)) {
                return view('admin/add_schedule', [
                    'validation' => $this->validator,
                    'showSidebar' => true,
                    'teachers' => $this->teacherModel->getAllTeachersWithUsers(),
                    'classes' => $this->classModel->findAll(),
                    'rooms' => $this->roomModel->findAll(),
                    'sections' => $this->sectionModel->findAll()
                ]);
            }
            $data = [
                'class_id' => $this->request->getPost('class_id'),
                'teacher_id' => $this->request->getPost('teacher_id'),
                'room_id' => $this->request->getPost('room_id'),
                'section_id' => $this->request->getPost('section_id') ?: null,
                'day_of_week' => $this->request->getPost('day_of_week'),
                'time_slot' => $this->request->getPost('time_slot'),
                'status' => 'MANUAL_ADJUSTED'
            ];
            if ($this->scheduleModel->insert($data)) {
                session()->setFlashdata('success', 'Schedule added successfully!');
                return redirect()->to('/admin/schedules');
            }
            session()->setFlashdata('error', 'Failed to add schedule.');
        }
        return view('admin/add_schedule', [
            'showSidebar' => true,
            'teachers' => $this->teacherModel->getAllTeachersWithUsers(),
            'classes' => $this->classModel->findAll(),
            'rooms' => $this->roomModel->findAll(),
            'sections' => $this->sectionModel->findAll()
        ]);
    }

    public function editSchedule($scheduleId)
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;
        $schedule = $this->scheduleModel->find($scheduleId);
        if (!$schedule) {
            session()->setFlashdata('error', 'Schedule not found.');
            return redirect()->to('/admin/schedules');
        }
        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'class_id' => 'required|integer',
                'teacher_id' => 'required|integer',
                'room_id' => 'required|integer',
                'day_of_week' => 'required',
                'time_slot' => 'required'
            ];
            if (!$this->validate($rules)) {
                return view('admin/edit_schedule', [
                    'validation' => $this->validator,
                    'schedule' => $schedule,
                    'showSidebar' => true,
                    'teachers' => $this->teacherModel->getAllTeachersWithUsers(),
                    'classes' => $this->classModel->findAll(),
                    'rooms' => $this->roomModel->findAll(),
                    'sections' => $this->sectionModel->findAll()
                ]);
            }
            $data = [
                'class_id' => $this->request->getPost('class_id'),
                'teacher_id' => $this->request->getPost('teacher_id'),
                'room_id' => $this->request->getPost('room_id'),
                'section_id' => $this->request->getPost('section_id') ?: null,
                'day_of_week' => $this->request->getPost('day_of_week'),
                'time_slot' => $this->request->getPost('time_slot')
            ];
            $this->scheduleModel->update($scheduleId, $data);
            session()->setFlashdata('success', 'Schedule updated successfully!');
            return redirect()->to('/admin/schedules');
        }
        return view('admin/edit_schedule', [
            'schedule' => $schedule,
            'showSidebar' => true,
            'teachers' => $this->teacherModel->getAllTeachersWithUsers(),
            'classes' => $this->classModel->findAll(),
            'rooms' => $this->roomModel->findAll(),
            'sections' => $this->sectionModel->findAll()
        ]);
    }

    public function deleteSchedule($scheduleId)
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;
        $schedule = $this->scheduleModel->find($scheduleId);
        if ($schedule) {
            $this->scheduleModel->delete($scheduleId);
            session()->setFlashdata('success', 'Schedule deleted successfully!');
        } else {
            session()->setFlashdata('error', 'Schedule not found.');
        }
        return redirect()->to('/admin/schedules');
    }

    // Schedule Management
    public function schedules()
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;

        $view = $this->request->getGet('view');
        $today = date('l'); // e.g., 'Monday'
        
        // Always get both today's and all schedules for proper counts
        $allSchedules = $this->scheduleModel->getCompleteSchedule();
        $todaySchedules = $this->scheduleModel->getCompleteSchedule(null, $today);
        
        // Determine which schedules to display based on view
        if ($view === 'all') {
            $schedules = $allSchedules;
        } else {
            $schedules = $todaySchedules;
        }

        $data = [
            'title' => 'Manage Schedules',
            'showSidebar' => true,
            'schedules' => $schedules,
            'all_schedules' => $allSchedules,
            'today_schedules' => $todaySchedules,
            'teachers' => $this->teacherModel->getAllTeachersWithUsers(),
            'classes' => $this->classModel->findAll(),
            'rooms' => $this->roomModel->findAll(),
            'current_view' => $view === 'all' ? 'all' : 'today',
            'today' => $today
        ];

        return view('admin/schedules', $data);
    }

    public function generateSchedule()
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;

        if ($this->request->getMethod() === 'POST') {
            // Load the AI Scheduler
            $aiScheduler = new \App\Libraries\AIScheduler();
            $clearExisting = $this->request->getPost('clear_existing') === '1';
            $scope = $this->request->getPost('schedule_scope');
            $day = null;
            if ($scope === 'today') {
                $day = date('l');
            }
            // Generate the schedule (pass $day for today, null for semester)
            $result = $aiScheduler->generateOptimalSchedule($clearExisting, $day);

            // Build insights/conflicts HTML
            $detailsHtml = '';
            if (!empty($result['conflicts'])) {
                $detailsHtml .= '<ul class="mb-2">';
                foreach ($result['conflicts'] as $conflict) {
                    $detailsHtml .= '<li><b>' . esc($conflict['class']) . ':</b> ' . esc($conflict['reason']) . '</li>';
                }
                $detailsHtml .= '</ul>';
            }
            if (!empty($result['details'])) {
                $detailsHtml .= '<div><b>Assignment Details:</b><ul>';
                foreach ($result['details'] as $detail) {
                    if (!empty($detail['attempts'])) {
                        foreach ($detail['attempts'] as $a) {
                            $detailsHtml .= '<li>Class ID ' . esc($a['class_id']) . ' scheduled for Teacher ID ' . esc($a['teacher_id']) . ' in Room ID ' . esc($a['room_id']) . ' on ' . esc($a['day_of_week']) . ' at ' . esc($a['time_slot']) . '</li>';
                        }
                    }
                }
                $detailsHtml .= '</ul></div>';
            }

            // Find unscheduled teachers
            $allTeachers = $this->teacherModel->getAllTeachersWithUsers();
            $scheduledTeacherIds = $this->scheduleModel->select('teacher_id')->distinct()->findColumn('teacher_id');
            $unscheduledTeachers = array_filter($allTeachers, function($teacher) use ($scheduledTeacherIds) {
                return !in_array($teacher['teacher_id'], $scheduledTeacherIds);
            });
            session()->setFlashdata('unscheduled_teachers', $unscheduledTeachers);

            if ($result['success']) {
                $message = $result['message'] . " Scheduled {$result['scheduled']} out of {$result['total_classes']} classes.";
                if (!empty($result['conflicts'])) {
                    $message .= " Some classes could not be scheduled due to conflicts.";
                }
                session()->setFlashdata('success', $message);
            } else {
                session()->setFlashdata('error', $result['message']);
            }
            if ($detailsHtml) {
                session()->setFlashdata('ai_result_details', $detailsHtml);
            }
            return redirect()->to('/admin/generate-schedule');
        }

        // Analyze teacher load if requested
        $analyzeLoad = $this->request->getGet('analyze_load');
        $overloaded = $underloaded = $unscheduled = [];
    $ai_sentence = '';
    $ai_suggestion = '';
        if ($analyzeLoad) {
            $allTeachers = $this->teacherModel->getAllTeachersWithUsers();
            $scheduledTeacherIds = $this->scheduleModel->select('teacher_id')->distinct()->findColumn('teacher_id');
            foreach ($allTeachers as $teacher) {
                $workloadData = $this->teacherModel->getTeacherWorkload($teacher['teacher_id']);
                $workload = $workloadData['weekly_hours'] ?? 0;
                $max = $teacher['max_hours_per_week'] ?? 20;
                if (!in_array($teacher['teacher_id'], $scheduledTeacherIds)) {
                    $unscheduled[] = $teacher;
                } elseif ($workload > $max) {
                    $overloaded[] = array_merge($teacher, ['workload' => $workload, 'max' => $max]);
                } elseif ($workload < $max * 0.5) {
                    $underloaded[] = array_merge($teacher, ['workload' => $workload, 'max' => $max]);
                }
            }
            // Compose AI summary sentence and specific suggestions
            if (count($overloaded) === 0 && count($underloaded) === 0 && count($unscheduled) === 0) {
                $ai_sentence = "All teachers are optimally scheduled. Great job!";
                $ai_suggestion = "No action needed.";
            } else {
                $parts = [];
                $suggestions = [];
                if (count($overloaded) > 0) {
                    $parts[] = count($overloaded) . " teacher(s) are overloaded";
                    $names = array_map(function($t){ return $t['name']; }, $overloaded);
                    $suggestions[] = "Overloaded: " . implode(', ', $names) . ". Consider redistributing classes from these teachers to those with lighter workloads.";
                }
                if (count($underloaded) > 0) {
                    $parts[] = count($underloaded) . " teacher(s) are underloaded";
                    $names = array_map(function($t){ return $t['name']; }, $underloaded);
                    $suggestions[] = "Underloaded: " . implode(', ', $names) . ". Assign more classes to these teachers to utilize their available hours.";
                }
                if (count($unscheduled) > 0) {
                    $parts[] = count($unscheduled) . " teacher(s) are not scheduled";
                    $names = array_map(function($t){ return $t['name']; }, $unscheduled);
                    $suggestions[] = "Unscheduled: " . implode(', ', $names) . ". Assign classes to these teachers to ensure everyone has a fair workload.";
                }
                $ai_sentence = "AI Insight: " . implode(", ", $parts) . ". Please review the assignments for better balance.";
                $ai_suggestion = "AI Suggestion: " . implode(' ', $suggestions);
            }
        }
    $data = [
            'title' => 'Generate AI Schedule',
            'showSidebar' => true,
            'unscheduled_classes' => $this->classModel->getUnscheduledClasses(),
            'total_teachers' => $this->teacherModel->countAllResults(),
            'total_rooms' => $this->roomModel->countAllResults(),
            'analyze_load' => $analyzeLoad,
            'overloaded_teachers' => $overloaded,
            'underloaded_teachers' => $underloaded,
            'unscheduled_teachers' => $unscheduled,
            'ai_sentence' => $ai_sentence,
            'ai_suggestion' => $ai_suggestion
        ];
        return view('admin/generate_schedule', $data);
    }

    // Reports
    public function reports()
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;

        // Get analytics data using existing methods
        $scheduleStats = $this->scheduleModel->getScheduleStatistics();
        $roomUtilization = $this->roomModel->getRoomUtilization();
        $teacherWorkloads = $this->getTeacherWorkloads();

        $data = [
            'title' => 'Reports & Analytics',
            'showSidebar' => true,
            'schedule_stats' => $scheduleStats,
            'room_utilization' => $roomUtilization,
            'teacher_workloads' => $teacherWorkloads
        ];

        return view('admin/reports', $data);
    }

    private function getTeacherWorkloads()
    {
        $teachers = $this->teacherModel->getAllTeachersWithUsers();
        $workloads = [];

        foreach ($teachers as $teacher) {
            $workloadData = $this->teacherModel->getTeacherWorkload($teacher['teacher_id']);
            $workloads[] = [
                'teacher_id' => $teacher['teacher_id'],
                'teacher_name' => $teacher['name'],
                'specialization' => $teacher['specialization'],
                'max_hours' => $workloadData['max_hours'],
                'current_hours' => $workloadData['weekly_hours'],
                'available_hours' => $workloadData['available_hours'],
                'utilization_percentage' => $workloadData['utilization_percentage'],
                'schedule_count' => $workloadData['schedule_count'],
                'is_overloaded' => $workloadData['is_overloaded'],
                'status' => $workloadData['is_overloaded'] ? 'Overloaded' : 
                           ($workloadData['utilization_percentage'] > 80 ? 'High Load' : 
                           ($workloadData['utilization_percentage'] > 50 ? 'Moderate Load' : 'Light Load'))
            ];
        }

        return $workloads;
    }

    public function exportSchedules()
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;

        $schedules = $this->scheduleModel->getCompleteSchedule();
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['Class', 'Teacher', 'Room', 'Day', 'Time', 'Status'], NULL, 'A1');
        $row = 2;
        foreach ($schedules as $schedule) {
            $sheet->setCellValue('A' . $row, $schedule['class_name']);
            $sheet->setCellValue('B' . $row, $schedule['teacher_name']);
            $sheet->setCellValue('C' . $row, $schedule['room_name']);
            $sheet->setCellValue('D' . $row, $schedule['day_of_week']);
            $sheet->setCellValue('E' . $row, $schedule['time_slot']);
            $sheet->setCellValue('F' . $row, $schedule['status']);
            $row++;
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="schedules.xlsx"');
        header('Cache-Control: max-age=0');
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    // === SECTIONS MANAGEMENT ===

    // Sections List
    public function sections()
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;
        $data = [
            'title' => 'Manage Sections',
            'showSidebar' => true,
            'sections' => $this->sectionModel->getAllSections()
        ];
        return view('admin/sections', $data);
    }

    // Add Section
    public function addSection()
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'section_code' => 'required|min_length[4]|max_length[20]',
                'year_level' => 'required|integer|greater_than[0]|less_than[5]',
                'course' => 'required|min_length[2]|max_length[10]',
                'section_letter' => 'required|min_length[1]|max_length[5]',
                'student_count' => 'required|integer|greater_than[0]'
            ];

            if (!$this->validate($rules)) {
                return view('admin/add_section', ['validation' => $this->validator, 'showSidebar' => true]);
            }

            $sectionCode = $this->request->getPost('section_code');
            if ($this->sectionModel->sectionExists($sectionCode)) {
                session()->setFlashdata('error', 'Section code already exists!');
                return view('admin/add_section', ['showSidebar' => true]);
            }

            $sectionData = [
                'section_code' => $sectionCode,
                'year_level' => $this->request->getPost('year_level'),
                'course' => $this->request->getPost('course'),
                'section_letter' => $this->request->getPost('section_letter'),
                'student_count' => $this->request->getPost('student_count'),
                'status' => $this->request->getPost('status') ?? 'active'
            ];

            if ($this->sectionModel->insert($sectionData)) {
                session()->setFlashdata('success', 'Section added successfully!');
                return redirect()->to('/admin/sections');
            }
            session()->setFlashdata('error', 'Failed to add section. Please try again.');
        }
        return view('admin/add_section', ['showSidebar' => true]);
    }

    // Edit Section
    public function editSection($sectionId)
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;
        
        $section = $this->sectionModel->find($sectionId);
        if (!$section) {
            session()->setFlashdata('error', 'Section not found.');
            return redirect()->to('/admin/sections');
        }

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'section_code' => 'required|min_length[4]|max_length[20]',
                'year_level' => 'required|integer|greater_than[0]|less_than[5]',
                'course' => 'required|min_length[2]|max_length[10]',
                'section_letter' => 'required|min_length[1]|max_length[5]',
                'student_count' => 'required|integer|greater_than[0]'
            ];

            if (!$this->validate($rules)) {
                return view('admin/edit_section', [
                    'validation' => $this->validator,
                    'section' => $section,
                    'showSidebar' => true
                ]);
            }

            $sectionCode = $this->request->getPost('section_code');
            if ($this->sectionModel->sectionExists($sectionCode, $sectionId)) {
                session()->setFlashdata('error', 'Section code already exists!');
                return view('admin/edit_section', [
                    'section' => $section,
                    'showSidebar' => true
                ]);
            }

            $sectionData = [
                'section_code' => $sectionCode,
                'year_level' => $this->request->getPost('year_level'),
                'course' => $this->request->getPost('course'),
                'section_letter' => $this->request->getPost('section_letter'),
                'student_count' => $this->request->getPost('student_count'),
                'status' => $this->request->getPost('status')
            ];

            $this->sectionModel->update($sectionId, $sectionData);
            session()->setFlashdata('success', 'Section updated successfully!');
            return redirect()->to('/admin/sections');
        }

        return view('admin/edit_section', [
            'section' => $section,
            'showSidebar' => true
        ]);
    }

    // Delete Section
    public function deleteSection($sectionId)
    {
        $authCheck = $this->requireRole('admin');
        if ($authCheck) return $authCheck;
        
        $section = $this->sectionModel->find($sectionId);
        if (!$section) {
            session()->setFlashdata('error', 'Section not found.');
            return redirect()->to('/admin/sections');
        }

        $this->sectionModel->delete($sectionId);
        session()->setFlashdata('success', 'Section deleted successfully!');
        return redirect()->to('/admin/sections');
    }
}