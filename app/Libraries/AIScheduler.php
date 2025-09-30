<?php

namespace App\Libraries;

use App\Models\TeacherModel;
use App\Models\ClassModel;
use App\Models\RoomModel;
use App\Models\ScheduleModel;

class AIScheduler
{
    protected $teacherModel;
    protected $classModel;
    protected $roomModel;
    protected $scheduleModel;
    
    // Time slots available for scheduling
    protected $timeSlots = [
        '08:00-10:00',
        '10:00-12:00',
        '13:00-15:00',
        '15:00-17:00'
    ];
    
    // Days of the week
    protected $daysOfWeek = [
        'Monday',
        'Tuesday', 
        'Wednesday',
        'Thursday',
        'Friday',
        'Saturday'
    ];

    public function __construct()
    {
        $this->teacherModel = new TeacherModel();
        $this->classModel = new ClassModel();
        $this->roomModel = new RoomModel();
        $this->scheduleModel = new ScheduleModel();
    }

    /**
     * Main AI scheduling function
     * Uses constraint satisfaction and optimization algorithms
     */
    public function generateOptimalSchedule($clearExisting = false, $day = null)
    {
        try {
            // Clear existing schedules if requested
            if ($clearExisting) {
                $this->scheduleModel->clearAllSchedules();
            }

            // Get all required data
            $teachers = $this->teacherModel->getAllTeachersWithUsers();
            if ($day) {
                // Only schedule classes for the given day
                $classes = $this->classModel->getUnscheduledClassesForDay($day);
            } else {
                $classes = $this->classModel->getUnscheduledClasses();
            }
            $rooms = $this->roomModel->findAll();

            if (empty($teachers) || empty($classes) || empty($rooms)) {
                return [
                    'success' => false,
                    'message' => 'Insufficient data: Need at least one teacher, class, and room to generate schedule.',
                    'scheduled' => 0,
                    'conflicts' => []
                ];
            }

            $scheduledClasses = 0;
            $conflicts = [];
            $scheduleAttempts = [];

            // Process each class
            foreach ($classes as $class) {
                $attempts = $this->scheduleClass($class, $teachers, $rooms);
                
                if ($attempts['success']) {
                    $scheduledClasses++;
                    $scheduleAttempts[] = $attempts;
                } else {
                    $conflicts[] = [
                        'class' => $class['class_name'],
                        'reason' => $attempts['reason']
                    ];
                }
            }

            // Optimize workload distribution
            $this->optimizeWorkloadDistribution();

            return [
                'success' => true,
                'message' => "AI scheduling completed successfully!",
                'scheduled' => $scheduledClasses,
                'total_classes' => count($classes),
                'conflicts' => $conflicts,
                'details' => $scheduleAttempts
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'AI scheduling failed: ' . $e->getMessage(),
                'scheduled' => 0,
                'conflicts' => []
            ];
        }
    }

    /**
     * Schedule a single class using AI algorithms
     */
    protected function scheduleClass($class, $teachers, $rooms)
    {
        $classHours = $class['hours_per_week'];
        $scheduledHours = 0;
        $attempts = [];

        // Find suitable teachers for this class subject
        $suitableTeachers = $this->findSuitableTeachers($class, $teachers);
        
        if (empty($suitableTeachers)) {
            return [
                'success' => false,
                'reason' => "No suitable teachers found for {$class['subject']}"
            ];
        }

        // Try to schedule required hours
        while ($scheduledHours < $classHours) {
            $bestOption = $this->findBestScheduleOption($class, $suitableTeachers, $rooms);
            
            if (!$bestOption) {
                break;
            }

            // Create schedule entry
            $scheduleData = [
                'class_id' => $class['class_id'],
                'teacher_id' => $bestOption['teacher_id'],
                'room_id' => $bestOption['room_id'],
                'day_of_week' => $bestOption['day'],
                'time_slot' => $bestOption['time_slot'],
                'status' => 'AI_ASSIGNED'
            ];

            if ($this->scheduleModel->insert($scheduleData)) {
                $scheduledHours += $this->calculateHoursFromTimeSlot($bestOption['time_slot']);
                $attempts[] = $scheduleData;
            } else {
                break;
            }
        }

        return [
            'success' => $scheduledHours >= $classHours,
            'scheduled_hours' => $scheduledHours,
            'required_hours' => $classHours,
            'attempts' => $attempts,
            'reason' => $scheduledHours < $classHours ? 'Could not schedule all required hours' : 'Successfully scheduled'
        ];
    }

    /**
     * Find teachers suitable for a specific class
     */
    protected function findSuitableTeachers($class, $teachers)
    {
        $suitable = [];
        
        foreach ($teachers as $teacher) {
            // Check if teacher specialization matches the subject
            if (empty($teacher['specialization']) || 
                stripos($teacher['specialization'], $class['subject']) !== false ||
                stripos($class['subject'], $teacher['specialization']) !== false) {
                
                // Check if teacher has capacity
                $currentWorkload = $this->scheduleModel->getTeacherWeeklyHours($teacher['teacher_id']);
                if ($currentWorkload < $teacher['max_hours_per_week']) {
                    $suitable[] = $teacher;
                }
            }
        }

        // Sort by current workload (least loaded first)
        usort($suitable, function($a, $b) {
            $workloadA = $this->scheduleModel->getTeacherWeeklyHours($a['teacher_id']);
            $workloadB = $this->scheduleModel->getTeacherWeeklyHours($b['teacher_id']);
            return $workloadA <=> $workloadB;
        });

        return $suitable;
    }

    /**
     * Find the best scheduling option using AI optimization
     */
    protected function findBestScheduleOption($class, $teachers, $rooms)
    {
        $bestOption = null;
        $bestScore = -1;

        foreach ($this->daysOfWeek as $day) {
            foreach ($this->timeSlots as $timeSlot) {
                foreach ($teachers as $teacher) {
                    foreach ($rooms as $room) {
                        $score = $this->evaluateScheduleOption($class, $teacher, $room, $day, $timeSlot);
                        
                        if ($score > $bestScore) {
                            $bestScore = $score;
                            $bestOption = [
                                'teacher_id' => $teacher['teacher_id'],
                                'room_id' => $room['room_id'],
                                'day' => $day,
                                'time_slot' => $timeSlot,
                                'score' => $score
                            ];
                        }
                    }
                }
            }
        }

        return $bestOption;
    }

    /**
     * Evaluate a scheduling option using multiple criteria
     */
    protected function evaluateScheduleOption($class, $teacher, $room, $day, $timeSlot)
    {
        $score = 0;

        // Check for conflicts (mandatory)
        $conflicts = $this->scheduleModel->checkScheduleConflicts(
            $teacher['teacher_id'], 
            $room['room_id'], 
            $day, 
            $timeSlot
        );
        
        if (!empty($conflicts)) {
            return -1; // Invalid option
        }

        // Scoring criteria
        
        // 1. Teacher workload balance (higher score for less loaded teachers)
        $teacherWorkload = $this->scheduleModel->getTeacherWeeklyHours($teacher['teacher_id']);
        $workloadRatio = $teacherWorkload / $teacher['max_hours_per_week'];
        $score += (1 - $workloadRatio) * 100; // Max 100 points
        
        // 2. Room capacity vs class requirements (prefer appropriate sized rooms)
        // Assuming optimal room size is 1.2x class size requirement
        $optimalCapacity = 30; // Default assumption
        $capacityScore = 100 - abs($room['capacity'] - $optimalCapacity);
        $score += max(0, $capacityScore); // Max 100 points
        
        // 3. Preferred time consideration
        if (isset($class['preferred_time'])) {
            $preferredTime = strtolower($class['preferred_time']);
            $currentTime = strtolower($timeSlot);
            
            if (($preferredTime === 'morning' && strpos($currentTime, '08:00') !== false) ||
                ($preferredTime === 'afternoon' && strpos($currentTime, '13:00') !== false)) {
                $score += 50; // Bonus for preferred time
            }
        }
        
        // 4. Day distribution (prefer spreading classes across different days)
        $teacherDayCount = $this->getTeacherDayCount($teacher['teacher_id'], $day);
        $score += (5 - $teacherDayCount) * 20; // Max 100 points
        
        // 5. Consecutive class penalty (avoid back-to-back classes)
        if ($this->hasConsecutiveClass($teacher['teacher_id'], $day, $timeSlot)) {
            $score -= 30; // Penalty for consecutive classes
        }

        return $score;
    }

    /**
     * Count how many classes a teacher has on a specific day
     */
    protected function getTeacherDayCount($teacherId, $day)
    {
        return count($this->scheduleModel->getCompleteSchedule($teacherId, $day));
    }

    /**
     * Check if teacher has consecutive classes
     */
    protected function hasConsecutiveClass($teacherId, $day, $timeSlot)
    {
        $daySchedule = $this->scheduleModel->getCompleteSchedule($teacherId, $day);
        
        foreach ($daySchedule as $schedule) {
            if ($this->areConsecutiveTimeSlots($schedule['time_slot'], $timeSlot)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check if two time slots are consecutive
     */
    protected function areConsecutiveTimeSlots($slot1, $slot2)
    {
        $timeSlotOrder = [
            '08:00-10:00' => 1,
            '10:00-12:00' => 2,
            '13:00-15:00' => 3,
            '15:00-17:00' => 4
        ];
        
        $order1 = $timeSlotOrder[$slot1] ?? 0;
        $order2 = $timeSlotOrder[$slot2] ?? 0;
        
        return abs($order1 - $order2) === 1;
    }

    /**
     * Optimize workload distribution after initial scheduling
     */
    protected function optimizeWorkloadDistribution()
    {
        $teachers = $this->teacherModel->getAllTeachersWithUsers();
        $overloadedTeachers = [];
        $underloadedTeachers = [];

        // Identify overloaded and underloaded teachers
        foreach ($teachers as $teacher) {
            $workload = $this->scheduleModel->getTeacherWeeklyHours($teacher['teacher_id']);
            $maxHours = $teacher['max_hours_per_week'];
            
            if ($workload > $maxHours) {
                $overloadedTeachers[] = [
                    'teacher' => $teacher,
                    'excess' => $workload - $maxHours
                ];
            } elseif ($workload < $maxHours * 0.8) { // Less than 80% utilization
                $underloadedTeachers[] = [
                    'teacher' => $teacher,
                    'available' => $maxHours - $workload
                ];
            }
        }

        // Try to balance workloads by reassigning classes
        foreach ($overloadedTeachers as $overloaded) {
            $this->redistributeTeacherLoad($overloaded, $underloadedTeachers);
        }
    }

    /**
     * Redistribute load from overloaded teacher to underloaded teachers
     */
    protected function redistributeTeacherLoad($overloadedData, $underloadedTeachers)
    {
        $overloadedTeacher = $overloadedData['teacher'];
        $teacherSchedules = $this->scheduleModel->getTeacherSchedule($overloadedTeacher['teacher_id']);
        
        foreach ($teacherSchedules as $schedule) {
            foreach ($underloadedTeachers as $underloaded) {
                $targetTeacher = $underloaded['teacher'];
                
                // Check if the underloaded teacher can take this class
                if ($this->canTeacherTakeClass($targetTeacher, $schedule)) {
                    // Check for conflicts
                    $conflicts = $this->scheduleModel->checkScheduleConflicts(
                        $targetTeacher['teacher_id'],
                        $schedule['room_id'],
                        $schedule['day_of_week'],
                        $schedule['time_slot'],
                        $schedule['schedule_id']
                    );
                    
                    if (empty($conflicts)) {
                        // Reassign the class
                        $this->scheduleModel->update($schedule['schedule_id'], [
                            'teacher_id' => $targetTeacher['teacher_id'],
                            'status' => 'AI_ASSIGNED'
                        ]);
                        
                        // Update available capacity
                        $underloaded['available'] -= $this->calculateHoursFromTimeSlot($schedule['time_slot']);
                        break;
                    }
                }
            }
        }
    }

    /**
     * Check if a teacher can take a specific class
     */
    protected function canTeacherTakeClass($teacher, $schedule)
    {
        // Get class information
        $class = $this->classModel->find($schedule['class_id']);
        
        if (!$class) return false;
        
        // Check specialization match
        if (!empty($teacher['specialization'])) {
            return stripos($teacher['specialization'], $class['subject']) !== false ||
                   stripos($class['subject'], $teacher['specialization']) !== false;
        }
        
        return true; // If no specialization specified, can teach any subject
    }

    /**
     * Calculate hours from time slot string
     */
    protected function calculateHoursFromTimeSlot($timeSlot)
    {
        if (preg_match('/(\d{2}):(\d{2})-(\d{2}):(\d{2})/', $timeSlot, $matches)) {
            $startHour = (int)$matches[1];
            $startMinute = (int)$matches[2];
            $endHour = (int)$matches[3];
            $endMinute = (int)$matches[4];
            
            $startTime = $startHour + ($startMinute / 60);
            $endTime = $endHour + ($endMinute / 60);
            
            return $endTime - $startTime;
        }
        
        return 2; // Default 2 hours
    }

    /**
     * Get scheduling statistics
     */
    public function getSchedulingStats()
    {
        $teachers = $this->teacherModel->getAllTeachersWithUsers();
        $stats = [
            'total_teachers' => count($teachers),
            'teacher_utilization' => [],
            'average_utilization' => 0,
            'overloaded_teachers' => 0,
            'underutilized_teachers' => 0
        ];

        $totalUtilization = 0;

        foreach ($teachers as $teacher) {
            $workload = $this->scheduleModel->getTeacherWeeklyHours($teacher['teacher_id']);
            $maxHours = $teacher['max_hours_per_week'];
            $utilization = ($workload / $maxHours) * 100;
            
            $stats['teacher_utilization'][] = [
                'name' => $teacher['name'],
                'workload' => $workload,
                'max_hours' => $maxHours,
                'utilization' => $utilization
            ];
            
            $totalUtilization += $utilization;
            
            if ($utilization > 100) {
                $stats['overloaded_teachers']++;
            } elseif ($utilization < 60) {
                $stats['underutilized_teachers']++;
            }
        }

        $stats['average_utilization'] = $totalUtilization / count($teachers);

        return $stats;
    }
}