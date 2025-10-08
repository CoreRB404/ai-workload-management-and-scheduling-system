<?php

namespace App\Libraries;

use App\Models\TeacherModel;
use App\Models\ClassModel;
use App\Models\RoomModel;
use App\Models\ScheduleModel;

class ConflictDetector
{
    protected $teacherModel;
    protected $classModel;
    protected $roomModel;
    protected $scheduleModel;

    public function __construct()
    {
        $this->teacherModel = new TeacherModel();
        $this->classModel = new ClassModel();
        $this->roomModel = new RoomModel();
        $this->scheduleModel = new ScheduleModel();
    }

    /**
     * Analyze all scheduling conflicts and provide explanations
     */
    public function analyzeScheduleConflicts()
    {
        $analysis = [
            'total_schedules' => 0,
            'conflict_count' => 0,
            'no_conflict_count' => 0,
            'conflicts' => [],
            'no_conflicts' => [],
            'summary' => ''
        ];

        // Get all current schedules
        $schedules = $this->scheduleModel->findAll();
        $analysis['total_schedules'] = count($schedules);

        if (empty($schedules)) {
            $analysis['summary'] = 'No schedules found to analyze.';
            return $analysis;
        }

        // Check each schedule for conflicts
        foreach ($schedules as $schedule) {
            $conflicts = $this->detectConflictsForSchedule($schedule);
            
            if (!empty($conflicts)) {
                $analysis['conflict_count']++;
                $analysis['conflicts'][] = [
                    'schedule' => $schedule,
                    'conflicts' => $conflicts,
                    'explanation' => $this->explainConflicts($schedule, $conflicts)
                ];
            } else {
                $analysis['no_conflict_count']++;
                $analysis['no_conflicts'][] = [
                    'schedule' => $schedule,
                    'explanation' => $this->explainNoConflicts($schedule)
                ];
            }
        }

        // Generate summary
        $conflictPercentage = round(($analysis['conflict_count'] / $analysis['total_schedules']) * 100, 1);
        $analysis['summary'] = $this->generateSummary($analysis['total_schedules'], $analysis['conflict_count'], $conflictPercentage);

        return $analysis;
    }

    /**
     * Detect conflicts for a specific schedule
     */
    protected function detectConflictsForSchedule($schedule)
    {
        $conflicts = [];

        // Check for teacher conflicts (same teacher, same time, different class)
        $teacherConflicts = $this->scheduleModel->db->table('schedules s1')
            ->select('s1.*, s2.class_id as conflict_class_id, s2.room_id as conflict_room_id')
            ->join('schedules s2', 's1.teacher_id = s2.teacher_id AND s1.day_of_week = s2.day_of_week AND s1.time_slot = s2.time_slot AND s1.schedule_id != s2.schedule_id')
            ->where('s1.schedule_id', $schedule['schedule_id'])
            ->get()->getResultArray();

        if (!empty($teacherConflicts)) {
            foreach ($teacherConflicts as $conflict) {
                $conflicts[] = [
                    'type' => 'TEACHER_CONFLICT',
                    'details' => $conflict
                ];
            }
        }

        // Check for room conflicts (same room, same time, different class)
        $roomConflicts = $this->scheduleModel->db->table('schedules s1')
            ->select('s1.*, s2.class_id as conflict_class_id, s2.teacher_id as conflict_teacher_id')
            ->join('schedules s2', 's1.room_id = s2.room_id AND s1.day_of_week = s2.day_of_week AND s1.time_slot = s2.time_slot AND s1.schedule_id != s2.schedule_id')
            ->where('s1.schedule_id', $schedule['schedule_id'])
            ->get()->getResultArray();

        if (!empty($roomConflicts)) {
            foreach ($roomConflicts as $conflict) {
                $conflicts[] = [
                    'type' => 'ROOM_CONFLICT',
                    'details' => $conflict
                ];
            }
        }

        return $conflicts;
    }

    /**
     * Explain why conflicts exist
     */
    protected function explainConflicts($schedule, $conflicts)
    {
        $explanations = [];
        
        // Get schedule details
        $teacher = $this->getTeacherName($schedule['teacher_id']);
        $class = $this->getClassName($schedule['class_id']);
        $room = $this->getRoomName($schedule['room_id']);
        
        foreach ($conflicts as $conflict) {
            if ($conflict['type'] === 'TEACHER_CONFLICT') {
                $conflictClass = $this->getClassName($conflict['details']['conflict_class_id']);
                $conflictRoom = $this->getRoomName($conflict['details']['conflict_room_id']);
                
                $explanations[] = [
                    'type' => 'Teacher Double-Booking',
                    'reason' => "❌ **Teacher Conflict Detected**",
                    'details' => "Teacher **{$teacher}** is scheduled to teach both **{$class}** (in {$room}) and **{$conflictClass}** (in {$conflictRoom}) at the same time: {$schedule['day_of_week']} {$schedule['time_slot']}",
                    'impact' => "A teacher cannot be in two places at once",
                    'solution' => "Move one of the classes to a different time slot or assign a different teacher"
                ];
            }
            
            if ($conflict['type'] === 'ROOM_CONFLICT') {
                $conflictClass = $this->getClassName($conflict['details']['conflict_class_id']);
                $conflictTeacher = $this->getTeacherName($conflict['details']['conflict_teacher_id']);
                
                $explanations[] = [
                    'type' => 'Room Double-Booking',
                    'reason' => "❌ **Room Conflict Detected**",
                    'details' => "Room **{$room}** is booked for both **{$class}** (taught by {$teacher}) and **{$conflictClass}** (taught by {$conflictTeacher}) at the same time: {$schedule['day_of_week']} {$schedule['time_slot']}",
                    'impact' => "A room cannot accommodate multiple classes simultaneously",
                    'solution' => "Move one of the classes to a different room or time slot"
                ];
            }
        }

        return $explanations;
    }

    /**
     * Explain why there are no conflicts
     */
    protected function explainNoConflicts($schedule)
    {
        // Get schedule details
        $teacher = $this->getTeacherName($schedule['teacher_id']);
        $class = $this->getClassName($schedule['class_id']);
        $room = $this->getRoomName($schedule['room_id']);
        
        return [
            'type' => 'No Conflicts',
            'reason' => "✅ **No Conflicts Detected**",
            'details' => "The assignment of **{$class}** with teacher **{$teacher}** in **{$room}** on {$schedule['day_of_week']} at {$schedule['time_slot']} has no scheduling conflicts",
            'why_no_conflict' => [
                "✅ Teacher **{$teacher}** is not scheduled for any other class at this time",
                "✅ Room **{$room}** is not booked for any other class at this time",
                "✅ All resources (teacher, room, time) are uniquely assigned"
            ],
            'benefits' => "This schedule slot is optimally utilized with no resource conflicts"
        ];
    }

    /**
     * Generate analysis summary
     */
    protected function generateSummary($total, $conflictCount, $conflictPercentage)
    {
        if ($conflictCount === 0) {
            return "🎉 **Excellent!** All {$total} scheduled classes have no conflicts. Your scheduling system is working perfectly!";
        } elseif ($conflictPercentage <= 10) {
            return "✅ **Good!** Only {$conflictCount} out of {$total} schedules ({$conflictPercentage}%) have conflicts. Minor adjustments needed.";
        } elseif ($conflictPercentage <= 25) {
            return "⚠️ **Attention Needed!** {$conflictCount} out of {$total} schedules ({$conflictPercentage}%) have conflicts. Moderate optimization required.";
        } else {
            return "🚨 **Critical!** {$conflictCount} out of {$total} schedules ({$conflictPercentage}%) have conflicts. Major scheduling overhaul needed.";
        }
    }

    /**
     * Get teacher name by ID
     */
    protected function getTeacherName($teacherId)
    {
        $teacher = $this->teacherModel->db->table('teachers t')
            ->select('u.name')
            ->join('users u', 'u.user_id = t.user_id')
            ->where('t.teacher_id', $teacherId)
            ->get()->getRowArray();
        
        return $teacher ? $teacher['name'] : "Unknown Teacher";
    }

    /**
     * Get class name by ID
     */
    protected function getClassName($classId)
    {
        $class = $this->classModel->find($classId);
        return $class ? $class['class_name'] : "Unknown Class";
    }

    /**
     * Get room name by ID
     */
    protected function getRoomName($roomId)
    {
        $room = $this->roomModel->find($roomId);
        return $room ? $room['room_name'] : "Unknown Room";
    }

    /**
     * Get conflict statistics for dashboard
     */
    public function getConflictStatistics()
    {
        $analysis = $this->analyzeScheduleConflicts();
        
        return [
            'total_schedules' => $analysis['total_schedules'],
            'conflict_count' => $analysis['conflict_count'],
            'no_conflict_count' => $analysis['no_conflict_count'],
            'conflict_percentage' => $analysis['total_schedules'] > 0 ? round(($analysis['conflict_count'] / $analysis['total_schedules']) * 100, 1) : 0,
            'status' => $analysis['conflict_count'] === 0 ? 'EXCELLENT' : ($analysis['conflict_count'] <= 3 ? 'GOOD' : 'NEEDS_ATTENTION')
        ];
    }
}