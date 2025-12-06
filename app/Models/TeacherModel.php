<?php

namespace App\Models;

use CodeIgniter\Model;

class TeacherModel extends Model
{
    protected $table = 'teachers';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'employee_id',
        'first_name',
        'last_name',
        'email',
        'department',
        'max_hours_per_week',
        'preferred_days',
        'status'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    // Validation
    protected $validationRules = [
        'employee_id' => 'required|is_unique[teachers.employee_id]|max_length[50]',
        'first_name' => 'required|max_length[100]',
        'last_name' => 'required|max_length[100]',
        'email' => 'required|valid_email|is_unique[teachers.email]',
        'department' => 'required|max_length[100]',
        'max_hours_per_week' => 'integer',
        'status' => 'in_list[active,inactive]'
    ];

    protected $validationMessages = [];
    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    public function getActiveTeachers()
    {
        return $this->where('status', 'active')->findAll();
    }

    public function getTeachersByDepartment($department)
    {
        return $this->where('department', $department)
                    ->where('status', 'active')
                    ->findAll();
    }

    public function getTeacherWithSchedules($teacherId, $semester, $schoolYear)
    {
        $db = \Config\Database::connect();
        $builder = $db->table('teachers');
        
        return $builder->select('teachers.*, 
                                COUNT(schedules.id) as total_schedules,
                                SUM(subjects.hours_per_week) as total_hours')
                      ->join('schedules', 'schedules.teacher_id = teachers.id', 'left')
                      ->join('subjects', 'subjects.id = schedules.subject_id', 'left')
                      ->where('teachers.id', $teacherId)
                      ->where('schedules.semester', $semester)
                      ->where('schedules.school_year', $schoolYear)
                      ->groupBy('teachers.id')
                      ->get()
                      ->getRowArray();
    }

    public function getFullName($teacherData)
    {
        return $teacherData['first_name'] . ' ' . $teacherData['last_name'];
    }
}
