<?php

namespace App\Models;

use CodeIgniter\Model;

class TeacherModel extends Model
{
    protected $useTimestamps = false;
    protected $table = 'teachers';
    protected $primaryKey = 'teacher_id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = ['user_id', 'specialization', 'max_hours_per_week', 'availability'];

    // Validation
    protected $validationRules = [
        'user_id' => 'required|integer',
        'specialization' => 'permit_empty|max_length[100]',
        'max_hours_per_week' => 'permit_empty|integer|greater_than[0]|less_than[50]',
        'availability' => 'permit_empty'
    ];

    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    // Get teacher with user information
    public function getTeacherWithUser($teacherId = null)
    {
        $builder = $this->db->table('teachers t');
        $builder->select('t.*, u.name, u.email, u.role');
        $builder->join('users u', 'u.user_id = t.user_id');
        
        if ($teacherId) {
            $builder->where('t.teacher_id', $teacherId);
            return $builder->get()->getRowArray();
        }
        
        return $builder->get()->getResultArray();
    }

    // Get all teachers with their user info
    public function getAllTeachersWithUsers()
    {
        return $this->getTeacherWithUser();
    }

    // Get teacher by user ID
    public function getTeacherByUserId($userId)
    {
        return $this->where('user_id', $userId)->first();
    }

    // Get teacher workload with details
    public function getTeacherWorkload($teacherId)
    {
        $scheduleModel = new \App\Models\ScheduleModel();
        
        // Get basic weekly hours
        $weeklyHours = $scheduleModel->getTeacherWeeklyHours($teacherId);
        
        // Get detailed schedule information
        $schedules = $scheduleModel->where('teacher_id', $teacherId)->findAll();
        
        // Get teacher max hours
        $teacher = $this->find($teacherId);
        $maxHours = $teacher['max_hours_per_week'] ?? 20;
        
        return [
            'weekly_hours' => $weeklyHours,
            'max_hours' => $maxHours,
            'utilization_percentage' => $maxHours > 0 ? round(($weeklyHours / $maxHours) * 100, 1) : 0,
            'available_hours' => max(0, $maxHours - $weeklyHours),
            'schedule_count' => count($schedules),
            'is_overloaded' => $weeklyHours > $maxHours
        ];
    }

    // Check if teacher is available for specific time slot
    public function isAvailable($teacherId, $dayOfWeek, $timeSlot)
    {
        $scheduleModel = new \App\Models\ScheduleModel();
        return $scheduleModel->checkTeacherAvailability($teacherId, $dayOfWeek, $timeSlot);
    }
}