<?php

namespace App\Controllers;

use App\Models\RoomModel;
use App\Models\ScheduleModel;
use App\Models\ClassModel;

class StaffController extends BaseController
{
    protected $roomModel;
    protected $scheduleModel;
    protected $classModel;

    public function __construct()
    {
        $this->roomModel = new RoomModel();
        $this->scheduleModel = new ScheduleModel();
        $this->classModel = new ClassModel();
    }

    public function dashboard()
    {
        $authCheck = $this->requireRole('staff');
        if ($authCheck) return $authCheck;

        $data = [
            'title' => 'Staff Dashboard',
            'showSidebar' => true,
            'stats' => [
                'total_rooms' => $this->roomModel->countAllResults(),
                'total_schedules' => $this->scheduleModel->countAllResults(),
                'room_utilization' => $this->roomModel->getRoomUtilization()
            ],
            'todays_schedule' => $this->getTodaysSchedule(),
            'room_availability' => $this->getCurrentRoomAvailability()
        ];

        return view('staff/dashboard', $data);
    }

    public function rooms()
    {
        $authCheck = $this->requireRole('staff');
        if ($authCheck) return $authCheck;

        $data = [
            'title' => 'Room Management',
            'showSidebar' => true,
            'rooms' => $this->roomModel->getRoomUtilization()
        ];

        return view('staff/rooms', $data);
    }

    public function roomSchedule($roomId = null)
    {
        $authCheck = $this->requireRole('staff');
        if ($authCheck) return $authCheck;

        if (!$roomId) {
            return redirect()->to('/staff/rooms');
        }

        // Get room details and its schedule
        $room = $this->roomModel->find($roomId);
        if (!$room) {
            session()->setFlashdata('error', 'Room not found.');
            return redirect()->to('/staff/rooms');
        }

        $schedule = $this->scheduleModel->getCompleteSchedule();
        $roomSchedule = array_filter($schedule, function($item) use ($roomId) {
            return $item['room_id'] == $roomId;
        });

        $data = [
            'title' => 'Room Schedule - ' . $room['room_name'],
            'showSidebar' => true,
            'room' => $room,
            'schedule' => $roomSchedule
        ];

        return view('staff/room_schedule', $data);
    }

    public function attendance()
    {
        $authCheck = $this->requireRole('staff');
        if ($authCheck) return $authCheck;

        // This would be expanded to handle attendance tracking
        $data = [
            'title' => 'Attendance Management',
            'showSidebar' => true,
            'todays_classes' => $this->getTodaysSchedule()
        ];

        return view('staff/attendance', $data);
    }

    public function resources()
    {
        $authCheck = $this->requireRole('staff');
        if ($authCheck) return $authCheck;

        $data = [
            'title' => 'Resource Management',
            'showSidebar' => true,
            'rooms_by_type' => [
                'classrooms' => $this->roomModel->getRoomsByType('classroom'),
                'labs' => $this->roomModel->getRoomsByType('lab'),
                'halls' => $this->roomModel->getRoomsByType('hall')
            ]
        ];

        return view('staff/resources', $data);
    }

    public function reports()
    {
        $authCheck = $this->requireRole('staff');
        if ($authCheck) return $authCheck;

        $data = [
            'title' => 'Staff Reports',
            'showSidebar' => true,
            'room_utilization' => $this->roomModel->getRoomUtilization(),
            'schedule_stats' => $this->scheduleModel->getScheduleStatistics(),
            'daily_usage' => $this->getDailyRoomUsage()
        ];

        return view('staff/reports', $data);
    }

    private function getTodaysSchedule()
    {
        $today = date('l'); // Monday, Tuesday, etc.
        return $this->scheduleModel->getCompleteSchedule(null, $today);
    }

    private function getCurrentRoomAvailability()
    {
        $today = date('l');
        $currentTime = date('H:i');
        $timeSlots = [
            '08:00-10:00',
            '10:00-12:00',
            '13:00-15:00',
            '15:00-17:00'
        ];

        $availability = [];
        $rooms = $this->roomModel->findAll();

        foreach ($rooms as $room) {
            $roomAvailable = true;
            foreach ($timeSlots as $slot) {
                if (!$this->roomModel->isRoomAvailable($room['room_id'], $today, $slot)) {
                    $roomAvailable = false;
                    break;
                }
            }
            $availability[] = [
                'room' => $room,
                'available' => $roomAvailable
            ];
        }

        return $availability;
    }

    private function getDailyRoomUsage()
    {
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $usage = [];

        foreach ($days as $day) {
            $daySchedule = $this->scheduleModel->getCompleteSchedule(null, $day);
            $usage[$day] = count($daySchedule);
        }

        return $usage;
    }
}