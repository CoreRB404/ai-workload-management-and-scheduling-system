<?php

namespace App\Models;

use CodeIgniter\Model;

class DraftScheduleModel extends Model
{
    protected $table = 'draft_schedules';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'teacher_id',
        'subject_id',
        'section_id',
        'room_id',
        'day_of_week',
        'start_time',
        'end_time',
        'semester',
        'school_year',
        'ai_generated',
        'confidence_score'
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = null;

    protected $validationRules = [
        'teacher_id' => 'required|integer',
        'subject_id' => 'required|integer',
        'section_id' => 'required|integer',
        'room_id' => 'required|integer',
        'day_of_week' => 'required|in_list[Monday,Tuesday,Wednesday,Thursday,Friday,Saturday]',
        'start_time' => 'required',
        'end_time' => 'required',
        'semester' => 'required',
        'school_year' => 'required',
    ];

    protected $validationMessages = [];
    protected $skipValidation = false;

    public function getDraftSchedulesWithDetails($semester, $schoolYear)
    {
        $results = $this->select('draft_schedules.*, 
                             CONCAT(teachers.first_name, " ", teachers.last_name) as teacher_name,
                             subjects.subject_code, subjects.subject_name,
                             sections.section_name, sections.level,
                             rooms.room_number as room_name')
                    ->join('teachers', 'teachers.id = draft_schedules.teacher_id')
                    ->join('subjects', 'subjects.id = draft_schedules.subject_id')
                    ->join('sections', 'sections.id = draft_schedules.section_id')
                    ->join('rooms', 'rooms.id = draft_schedules.room_id')
                    ->where('draft_schedules.semester', $semester)
                    ->where('draft_schedules.school_year', $schoolYear)
                    ->orderBy('draft_schedules.day_of_week')
                    ->orderBy('draft_schedules.start_time')
                    ->findAll();
        
        return $results;
    }

    public function moveToSchedules($semester, $schoolYear)
    {
        $db = \Config\Database::connect();
        
        // Get count first
        $count = $this->where('semester', $semester)
                     ->where('school_year', $schoolYear)
                     ->countAllResults(false);
        
        if ($count == 0) {
            return 0;
        }
        
        // Copy draft schedules to schedules table
        $sql = "INSERT INTO schedules 
                (teacher_id, subject_id, section_id, room_id, day_of_week, 
                 start_time, end_time, semester, school_year, status, ai_generated, 
                 confidence_score, created_at, updated_at)
                SELECT teacher_id, subject_id, section_id, room_id, day_of_week,
                       start_time, end_time, semester, school_year, 'active', ai_generated,
                       confidence_score, NOW(), NOW()
                FROM draft_schedules
                WHERE semester = ? AND school_year = ?";
        
        $result = $db->query($sql, [$semester, $schoolYear]);
        
        if ($result) {
            // Delete the drafts after moving
            $this->where('semester', $semester)
                 ->where('school_year', $schoolYear)
                 ->delete();
            return $count;
        }
        
        return 0;
    }
    
    public function deleteAllDrafts($semester, $schoolYear)
    {
        $count = $this->where('semester', $semester)
                     ->where('school_year', $schoolYear)
                     ->countAllResults(false);
        
        if ($count == 0) {
            return 0;
        }
        
        $this->where('semester', $semester)
             ->where('school_year', $schoolYear)
             ->delete();
             
        return $count;
    }
}
