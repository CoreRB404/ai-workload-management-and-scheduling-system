<?php

namespace App\Models;

use CodeIgniter\Model;

class SectionModel extends Model
{
    protected $table = 'sections';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'section_name',
        'level',
        'program',
        'student_count',
        'semester',
        'school_year'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    // Validation
    protected $validationRules = [
        'section_name' => 'required|max_length[50]',
        'level' => 'required|max_length[50]',
        'program' => 'required|max_length[100]',
        'student_count' => 'required|integer',
        'semester' => 'required|max_length[50]',
        'school_year' => 'required|max_length[20]'
    ];

    protected $validationMessages = [];
    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    public function getSectionsByLevel($level)
    {
        return $this->where('level', $level)->findAll();
    }

    public function getSectionsBySemester($semester, $schoolYear)
    {
        return $this->where('semester', $semester)
                    ->where('school_year', $schoolYear)
                    ->findAll();
    }

    public function checkSectionAvailability($sectionId, $dayOfWeek, $startTime, $endTime, $semester, $schoolYear, $excludeScheduleId = null)
    {
        $db = \Config\Database::connect();
        $builder = $db->table('schedules');
        
        $builder->where('section_id', $sectionId)
                ->where('day_of_week', $dayOfWeek)
                ->where('semester', $semester)
                ->where('school_year', $schoolYear)
                ->where('status', 'active')
                ->groupStart()
                    ->where("(start_time <= '$startTime' AND end_time > '$startTime')")
                    ->orWhere("(start_time < '$endTime' AND end_time >= '$endTime')")
                    ->orWhere("(start_time >= '$startTime' AND end_time <= '$endTime')")
                ->groupEnd();
        
        if ($excludeScheduleId) {
            $builder->where('id !=', $excludeScheduleId);
        }
        
        return $builder->countAllResults() == 0;
    }
}
