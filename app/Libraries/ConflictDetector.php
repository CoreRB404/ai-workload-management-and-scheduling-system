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
        try {
            $analysis = [
                'total_schedules' => 0,
                'conflict_count' => 0,
                'no_conflict_count' => 0,
                'conflicts' => [],
                'no_conflicts' => [],
                'summary' => '',
                'debug_info' => [] // Add debug information
            ];

            // Get all current schedules with error handling
            try {
                $schedules = $this->scheduleModel->findAll();
                $analysis['debug_info'][] = "Found " . count($schedules) . " total schedules in database";
            } catch (\Exception $e) {
                log_message('error', 'ConflictDetector: Failed to fetch schedules - ' . $e->getMessage());
                $analysis['summary'] = 'Error: Unable to fetch schedules from database.';
                $analysis['error'] = $e->getMessage();
                return $analysis;
            }
            
            $analysis['total_schedules'] = count($schedules);

            if (empty($schedules)) {
                $analysis['summary'] = 'No schedules found to analyze.';
                return $analysis;
            }

            // Find all conflicts using a more efficient approach
            $conflictResult = $this->findAllConflicts();
            $conflictPairs = $conflictResult['conflicts'];
            $analysis['debug_info'] = array_merge($analysis['debug_info'], $conflictResult['debug_info']);
            $analysis['debug_info'][] = "Found " . count($conflictPairs) . " conflict pairs from SQL queries";
            
            $conflictedScheduleIds = [];
            
            // Process conflict pairs
            foreach ($conflictPairs as $conflictPair) {
                $schedule1Id = $conflictPair['schedule1_id'];
                $schedule2Id = $conflictPair['schedule2_id'];
                
                $analysis['debug_info'][] = "Processing conflict: Schedule {$schedule1Id} vs {$schedule2Id} ({$conflictPair['conflict_type']})";
                
                // Only process each schedule once as the primary schedule
                if (!in_array($schedule1Id, $conflictedScheduleIds)) {
                    $schedule1 = $this->findScheduleById($schedules, $schedule1Id);
                    if ($schedule1) {
                        $conflictedScheduleIds[] = $schedule1Id;
                        $analysis['conflict_count']++;
                        
                        $analysis['conflicts'][] = [
                            'schedule' => $schedule1,
                            'conflicts' => [$conflictPair],
                            'explanation' => $this->explainConflictPair($conflictPair)
                        ];
                        
                        $analysis['debug_info'][] = "Added conflict for schedule {$schedule1Id}";
                    } else {
                        $analysis['debug_info'][] = "Could not find schedule {$schedule1Id} in schedules array";
                    }
                }
            }
            
            // Count non-conflicted schedules
            foreach ($schedules as $schedule) {
                if (!in_array($schedule['schedule_id'], $conflictedScheduleIds)) {
                    $analysis['no_conflict_count']++;
                    $analysis['no_conflicts'][] = [
                        'schedule' => $schedule,
                        'explanation' => $this->explainNoConflicts($schedule)
                    ];
                }
            }

            $analysis['debug_info'][] = "Final counts - Conflicts: {$analysis['conflict_count']}, No conflicts: {$analysis['no_conflict_count']}";

            // Generate summary
            if ($analysis['total_schedules'] > 0) {
                $conflictPercentage = round(($analysis['conflict_count'] / $analysis['total_schedules']) * 100, 1);
                $analysis['summary'] = $this->generateSummary($analysis['total_schedules'], $analysis['conflict_count'], $conflictPercentage);
            } else {
                $analysis['summary'] = 'No valid schedules found to analyze.';
            }

            return $analysis;
            
        } catch (\Exception $e) {
            log_message('error', 'ConflictDetector: Critical error in analyzeScheduleConflicts - ' . $e->getMessage());
            return [
                'total_schedules' => 0,
                'conflict_count' => 0,
                'no_conflict_count' => 0,
                'conflicts' => [],
                'no_conflicts' => [],
                'summary' => 'Critical error occurred during conflict analysis.',
                'error' => $e->getMessage(),
                'debug_info' => ["Critical error: " . $e->getMessage()]
            ];
        }
    }

    /**
     * Find all scheduling conflicts in the database
     */
    protected function findAllConflicts()
    {
        $conflicts = [];
        $debug_info = [];
        
        // Debug: Log what we're looking for
        log_message('debug', 'ConflictDetector: Starting conflict detection');
        
        // First, let's see what schedules we have
        $allSchedules = $this->scheduleModel->findAll();
        log_message('debug', 'ConflictDetector: Found ' . count($allSchedules) . ' total schedules');
        
        // Find teacher conflicts (same teacher, same day, overlapping time)
        $teacherConflictQuery = "
            SELECT 
                s1.schedule_id as schedule1_id,
                s2.schedule_id as schedule2_id,
                s1.teacher_id,
                s1.day_of_week,
                s1.time_slot,
                s2.time_slot as time_slot2,
                s1.class_id as class1_id,
                s2.class_id as class2_id,
                s1.room_id as room1_id,
                s2.room_id as room2_id,
                'TEACHER_CONFLICT' as conflict_type
            FROM schedules s1
            JOIN schedules s2 ON 
                s1.teacher_id = s2.teacher_id 
                AND s1.day_of_week = s2.day_of_week 
                AND s1.schedule_id < s2.schedule_id
                AND (
                    -- Check for overlapping times
                    (SUBSTRING_INDEX(s1.time_slot, '-', 1) < SUBSTRING_INDEX(s2.time_slot, '-', -1) 
                     AND SUBSTRING_INDEX(s1.time_slot, '-', -1) > SUBSTRING_INDEX(s2.time_slot, '-', 1))
                    OR 
                    -- Also check for exact time matches
                    s1.time_slot = s2.time_slot
                )
        ";
        
        log_message('debug', 'ConflictDetector: Teacher conflict query: ' . $teacherConflictQuery);
        
        try {
            $teacherConflicts = $this->scheduleModel->db->query($teacherConflictQuery)->getResultArray();
            log_message('debug', 'ConflictDetector: Found ' . count($teacherConflicts) . ' teacher conflicts');
            
            $debug_info[] = "Teacher conflict query returned " . count($teacherConflicts) . " results";
            if (count($teacherConflicts) > 0) {
                $debug_info[] = "Teacher conflicts found: " . json_encode($teacherConflicts);
            }
            
            foreach ($teacherConflicts as $conflict) {
                $conflicts[] = $conflict;
                log_message('debug', 'ConflictDetector: Teacher conflict - Teacher ' . $conflict['teacher_id'] . ' on ' . $conflict['day_of_week'] . ' at ' . $conflict['time_slot']);
            }
        } catch (\Exception $e) {
            log_message('error', 'ConflictDetector: Teacher conflict query failed - ' . $e->getMessage());
            $debug_info[] = "Teacher conflict query failed: " . $e->getMessage();
        }
        
        // Find room conflicts (same room, same day, overlapping time, different teachers)
        $roomConflictQuery = "
            SELECT 
                s1.schedule_id as schedule1_id,
                s2.schedule_id as schedule2_id,
                s1.room_id,
                s1.day_of_week,
                s1.time_slot,
                s2.time_slot as time_slot2,
                s1.class_id as class1_id,
                s2.class_id as class2_id,
                s1.teacher_id as teacher1_id,
                s2.teacher_id as teacher2_id,
                'ROOM_CONFLICT' as conflict_type
            FROM schedules s1
            JOIN schedules s2 ON 
                s1.room_id = s2.room_id 
                AND s1.day_of_week = s2.day_of_week 
                AND s1.schedule_id < s2.schedule_id
                AND s1.teacher_id != s2.teacher_id
                AND (
                    -- Check for overlapping times
                    (SUBSTRING_INDEX(s1.time_slot, '-', 1) < SUBSTRING_INDEX(s2.time_slot, '-', -1) 
                     AND SUBSTRING_INDEX(s1.time_slot, '-', -1) > SUBSTRING_INDEX(s2.time_slot, '-', 1))
                    OR 
                    -- Also check for exact time matches
                    s1.time_slot = s2.time_slot
                )
        ";
        
        log_message('debug', 'ConflictDetector: Room conflict query: ' . $roomConflictQuery);
        
        try {
            $roomConflicts = $this->scheduleModel->db->query($roomConflictQuery)->getResultArray();
            log_message('debug', 'ConflictDetector: Found ' . count($roomConflicts) . ' room conflicts');
            
            $debug_info[] = "Room conflict query returned " . count($roomConflicts) . " results";
            if (count($roomConflicts) > 0) {
                $debug_info[] = "Room conflicts found: " . json_encode($roomConflicts);
            }
            
            foreach ($roomConflicts as $conflict) {
                $conflicts[] = $conflict;
                log_message('debug', 'ConflictDetector: Room conflict - Room ' . $conflict['room_id'] . ' on ' . $conflict['day_of_week'] . ' at ' . $conflict['time_slot']);
            }
        } catch (\Exception $e) {
            log_message('error', 'ConflictDetector: Room conflict query failed - ' . $e->getMessage());
            $debug_info[] = "Room conflict query failed: " . $e->getMessage();
        }
        
        // Debug: Also do a manual check to see what we should find
        try {
            $manualCheck = $this->scheduleModel->db->query("
                SELECT 
                    s1.teacher_id, 
                    s1.day_of_week, 
                    s1.time_slot,
                    s2.time_slot as time_slot2,
                    s1.schedule_id as id1,
                    s2.schedule_id as id2,
                    s1.class_id as class1,
                    s2.class_id as class2
                FROM schedules s1
                JOIN schedules s2 ON 
                    s1.teacher_id = s2.teacher_id 
                    AND s1.day_of_week = s2.day_of_week 
                    AND s1.schedule_id < s2.schedule_id
                    AND (
                        -- Check for overlapping times
                        (SUBSTRING_INDEX(s1.time_slot, '-', 1) < SUBSTRING_INDEX(s2.time_slot, '-', -1) 
                         AND SUBSTRING_INDEX(s1.time_slot, '-', -1) > SUBSTRING_INDEX(s2.time_slot, '-', 1))
                        OR 
                        -- Also check for exact time matches
                        s1.time_slot = s2.time_slot
                    )
            ")->getResultArray();
            
            log_message('debug', 'ConflictDetector: Manual check found ' . count($manualCheck) . ' potential teacher conflicts');
            $debug_info[] = "Manual check found " . count($manualCheck) . " potential teacher conflicts";
            
            foreach ($manualCheck as $check) {
                log_message('debug', 'ConflictDetector: Potential - Teacher ' . $check['teacher_id'] . ' has overlapping times on ' . $check['day_of_week'] . ': ' . $check['time_slot'] . ' vs ' . $check['time_slot2'] . ' (Schedule IDs: ' . $check['id1'] . ', ' . $check['id2'] . ')');
                $debug_info[] = "Manual: Teacher {$check['teacher_id']} has overlapping times on {$check['day_of_week']}: {$check['time_slot']} vs {$check['time_slot2']} (IDs: {$check['id1']}, {$check['id2']})";
            }
            
            // If manual check finds conflicts but our main query doesn't, there's a query issue
            if (count($manualCheck) > 0 && count($conflicts) === 0) {
                log_message('error', 'ConflictDetector: Manual check found conflicts but main queries did not. Possible query issue.');
                $debug_info[] = "WARNING: Manual check found conflicts but SQL queries did not!";
                
                // Let's try a simpler approach for these conflicts
                foreach ($manualCheck as $check) {
                    // Create a conflict entry manually
                    $conflicts[] = [
                        'schedule1_id' => $check['id1'],
                        'schedule2_id' => $check['id2'],
                        'teacher_id' => $check['teacher_id'],
                        'day_of_week' => $check['day_of_week'],
                        'time_slot' => $check['time_slot'] . ' / ' . $check['time_slot2'],
                        'class1_id' => $check['class1'],
                        'class2_id' => $check['class2'],
                        'conflict_type' => 'TEACHER_CONFLICT'
                    ];
                    log_message('debug', 'ConflictDetector: Manually created conflict for teacher ' . $check['teacher_id']);
                    $debug_info[] = "Manually created conflict for teacher {$check['teacher_id']}";
                }
            }
        } catch (\Exception $e) {
            log_message('error', 'ConflictDetector: Manual check failed - ' . $e->getMessage());
            $debug_info[] = "Manual check failed: " . $e->getMessage();
        }
        
        log_message('debug', 'ConflictDetector: Total conflicts found: ' . count($conflicts));
        return [
            'conflicts' => $conflicts,
            'debug_info' => $debug_info
        ];
    }

    /**
     * Find schedule by ID from the schedules array
     */
    protected function findScheduleById($schedules, $scheduleId)
    {
        foreach ($schedules as $schedule) {
            if ($schedule['schedule_id'] == $scheduleId) {
                return $schedule;
            }
        }
        return null;
    }

    /**
     * Explain a specific conflict pair
     */
    protected function explainConflictPair($conflictPair)
    {
        $explanations = [];
        
        if ($conflictPair['conflict_type'] === 'TEACHER_CONFLICT') {
            $teacher = $this->getTeacherName($conflictPair['teacher_id']);
            $class1 = $this->getClassName($conflictPair['class1_id']);
            $class2 = $this->getClassName($conflictPair['class2_id']);
            $room1 = $this->getRoomName($conflictPair['room1_id']);
            $room2 = $this->getRoomName($conflictPair['room2_id']);
            
            $explanations[] = [
                'type' => 'Teacher Double-Booking',
                'reason' => "❌ **Teacher Conflict Detected**",
                'details' => "Teacher **{$teacher}** is scheduled to teach both **{$class1}** (in {$room1}) and **{$class2}** (in {$room2}) with overlapping times on {$conflictPair['day_of_week']}: {$conflictPair['time_slot']}",
                'impact' => "A teacher cannot be in two places at once",
                'solution' => "Move one of the classes to a different time slot or assign a different teacher"
            ];
        }
        
        if ($conflictPair['conflict_type'] === 'ROOM_CONFLICT') {
            $room = $this->getRoomName($conflictPair['room_id']);
            $class1 = $this->getClassName($conflictPair['class1_id']);
            $class2 = $this->getClassName($conflictPair['class2_id']);
            $teacher1 = $this->getTeacherName($conflictPair['teacher1_id']);
            $teacher2 = $this->getTeacherName($conflictPair['teacher2_id']);
            
            $explanations[] = [
                'type' => 'Room Double-Booking',
                'reason' => "❌ **Room Conflict Detected**",
                'details' => "Room **{$room}** is booked for both **{$class1}** (taught by {$teacher1}) and **{$class2}** (taught by {$teacher2}) with overlapping times on {$conflictPair['day_of_week']}: {$conflictPair['time_slot']}",
                'impact' => "A room cannot accommodate multiple classes simultaneously",
                'solution' => "Move one of the classes to a different room or time slot"
            ];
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