<?php

namespace App\Models;

use CodeIgniter\Model;

class ScheduleModel extends Model
{
    protected $table = 'schedules';
    protected $primaryKey = 'schedule_id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = ['class_id', 'teacher_id', 'room_id', 'section_id', 'day_of_week', 'time_slot', 'status'];

    // Validation
    protected $validationRules = [
        'class_id' => 'required|integer',
        'teacher_id' => 'required|integer',
        'room_id' => 'required|integer',
        'section_id' => 'permit_empty|integer',
        'day_of_week' => 'required|in_list[Monday,Tuesday,Wednesday,Thursday,Friday,Saturday]',
        'time_slot' => 'required|max_length[50]',
        'status' => 'permit_empty|in_list[AI_ASSIGNED,MANUAL_ADJUSTED]'
    ];

    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    // Get complete schedule with all details
    public function getCompleteSchedule($teacherId = null, $dayOfWeek = null)
    {
        $builder = $this->db->table('schedules s');
        $builder->select('s.schedule_id, s.class_id, s.teacher_id, s.room_id, s.section_id, s.day_of_week, s.time_slot, s.status,
                          c.class_name, c.subject, 
                          t.user_id, u.name as teacher_name, 
                          r.room_name, r.type as room_type, 
                          sec.section_code, sec.year_level, sec.course, sec.section_letter');
        $builder->join('classes c', 'c.class_id = s.class_id');
        $builder->join('teachers t', 't.teacher_id = s.teacher_id');
        $builder->join('users u', 'u.user_id = t.user_id');
        $builder->join('rooms r', 'r.room_id = s.room_id');
        $builder->join('sections sec', 'sec.section_id = s.section_id', 'left');
        
        if ($teacherId) {
            $builder->where('s.teacher_id', $teacherId);
        }
        
        if ($dayOfWeek) {
            $builder->where('s.day_of_week', $dayOfWeek);
        }
        
        $builder->orderBy('s.day_of_week, s.time_slot');
        $results = $builder->get()->getResultArray();
        
        // Debug the results
        $debugInfo = [];
        foreach ($results as &$row) {
            // Keep a separate debug array to avoid modifying the main results
            $debugInfo[] = [
                'schedule_id' => $row['schedule_id'],
                'section_id' => $row['section_id'] ?? 'null',
                'section_code' => $row['section_code'] ?? 'null'
            ];
            
            // Ensure section_code is set to something meaningful if null
            if (!isset($row['section_code']) || empty($row['section_code'])) {
                $row['section_code'] = 'Not Assigned';
            }
        }
        
        // You could log this debug info if needed
        // file_put_contents('schedule_debug.log', print_r($debugInfo, true), FILE_APPEND);
        
        return $results;
    }

    // Get teacher's schedule
    public function getTeacherSchedule($teacherId)
    {
        return $this->getCompleteSchedule($teacherId);
    }

    // Get teacher's weekly hours
    public function getTeacherWeeklyHours($teacherId)
    {
        $schedules = $this->where('teacher_id', $teacherId)->findAll();
        $totalHours = 0;
        
        foreach ($schedules as $schedule) {
            // Assuming each time slot is 2 hours (you can modify this logic)
            $timeSlot = $schedule['time_slot'];
            $hours = $this->calculateHoursFromTimeSlot($timeSlot);
            $totalHours += $hours;
        }
        
        return $totalHours;
    }

    // Check teacher availability
    public function checkTeacherAvailability($teacherId, $dayOfWeek, $timeSlot)
    {
        $builder = $this->db->table('schedules');
        $builder->where([
            'teacher_id' => $teacherId,
            'day_of_week' => $dayOfWeek,
            'time_slot' => $timeSlot
        ]);
        
        return $builder->countAllResults() === 0;
    }

    // Check for conflicts
    public function checkScheduleConflicts($teacherId, $roomId, $dayOfWeek, $timeSlot, $excludeScheduleId = null)
    {
        $conflicts = [];
        
        // Check teacher conflict
        $teacherConflict = $this->db->table('schedules')
            ->where([
                'teacher_id' => $teacherId,
                'day_of_week' => $dayOfWeek,
                'time_slot' => $timeSlot
            ]);
            
        if ($excludeScheduleId) {
            $teacherConflict->where('schedule_id !=', $excludeScheduleId);
        }
        
        if ($teacherConflict->countAllResults() > 0) {
            $conflicts[] = 'Teacher is already scheduled at this time';
        }
        
        // Check room conflict
        $roomConflict = $this->db->table('schedules')
            ->where([
                'room_id' => $roomId,
                'day_of_week' => $dayOfWeek,
                'time_slot' => $timeSlot
            ]);
            
        if ($excludeScheduleId) {
            $roomConflict->where('schedule_id !=', $excludeScheduleId);
        }
        
        if ($roomConflict->countAllResults() > 0) {
            $conflicts[] = 'Room is already booked at this time';
        }
        
        return $conflicts;
    }

    // Calculate hours from time slot string
    private function calculateHoursFromTimeSlot($timeSlot)
    {
        // Parse time slot like "08:00-10:00" to calculate hours
        if (preg_match('/(\d{2}):(\d{2})-(\d{2}):(\d{2})/', $timeSlot, $matches)) {
            $startHour = (int)$matches[1];
            $startMinute = (int)$matches[2];
            $endHour = (int)$matches[3];
            $endMinute = (int)$matches[4];
            
            $startTime = $startHour + ($startMinute / 60);
            $endTime = $endHour + ($endMinute / 60);
            
            return $endTime - $startTime;
        }
        
        return 2; // Default 2 hours if parsing fails
    }

    // Get schedule statistics
    public function getScheduleStatistics()
    {
        $stats = [];
        
        // Total scheduled classes
        $stats['total_schedules'] = $this->countAllResults();
        
        // AI vs Manual assignments
        $stats['ai_assigned'] = $this->where('status', 'AI_ASSIGNED')->countAllResults();
        $stats['manual_adjusted'] = $this->where('status', 'MANUAL_ADJUSTED')->countAllResults();
        
        // Schedule by day
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        foreach ($days as $day) {
            $stats['by_day'][$day] = $this->where('day_of_week', $day)->countAllResults();
        }
        
        return $stats;
    }

    // Delete all schedules (for regeneration)
    public function clearAllSchedules()
    {
        return $this->db->table('schedules')->truncate();
    }
}