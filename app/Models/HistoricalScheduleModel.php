<?php

namespace App\Models;

use CodeIgniter\Model;

class HistoricalScheduleModel extends Model
{
    protected $table = 'historical_schedules';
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
        'performance_rating',
        'conflicts_count',
        'notes'
    ];

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;

    /**
     * Get historical patterns for AI learning
     */
    public function getTeacherPatterns($teacherId)
    {
        return $this->select('teacher_id, subject_id, day_of_week, 
                             AVG(performance_rating) as avg_rating,
                             AVG(conflicts_count) as avg_conflicts,
                             COUNT(*) as frequency')
                    ->where('teacher_id', $teacherId)
                    ->groupBy(['teacher_id', 'subject_id', 'day_of_week'])
                    ->orderBy('avg_rating', 'DESC')
                    ->orderBy('avg_conflicts', 'ASC')
                    ->findAll();
    }

    /**
     * Get successful time slot patterns
     */
    public function getSuccessfulTimeSlots($subjectId)
    {
        return $this->select('subject_id, day_of_week, start_time, end_time,
                             AVG(performance_rating) as avg_rating,
                             COUNT(*) as frequency')
                    ->where('subject_id', $subjectId)
                    ->where('performance_rating >=', 4.0)
                    ->groupBy(['subject_id', 'day_of_week', 'start_time', 'end_time'])
                    ->orderBy('avg_rating', 'DESC')
                    ->limit(10)
                    ->findAll();
    }

    /**
     * Get room preferences based on subject
     */
    public function getRoomPreferences($subjectId)
    {
        return $this->select('subject_id, room_id,
                             AVG(performance_rating) as avg_rating,
                             COUNT(*) as usage_count')
                    ->where('subject_id', $subjectId)
                    ->groupBy(['subject_id', 'room_id'])
                    ->orderBy('avg_rating', 'DESC')
                    ->findAll();
    }

    /**
     * Get all patterns for ML training
     */
    public function getTrainingData()
    {
        return $this->select('historical_schedules.*,
                             teachers.department,
                             subjects.hours_per_week, subjects.level as subject_level,
                             sections.level as section_level, sections.student_count,
                             rooms.capacity, rooms.room_type')
                    ->join('teachers', 'teachers.id = historical_schedules.teacher_id')
                    ->join('subjects', 'subjects.id = historical_schedules.subject_id')
                    ->join('sections', 'sections.id = historical_schedules.section_id')
                    ->join('rooms', 'rooms.id = historical_schedules.room_id')
                    ->findAll();
    }

    /**
     * Import from active schedules to historical
     */
    public function importFromActiveSchedules($semester, $schoolYear, $performanceRating = 3.5)
    {
        $db = \Config\Database::connect();
        
        $sql = "INSERT INTO historical_schedules 
                (teacher_id, subject_id, section_id, room_id, day_of_week, 
                 start_time, end_time, semester, school_year, performance_rating, created_at)
                SELECT teacher_id, subject_id, section_id, room_id, day_of_week,
                       start_time, end_time, semester, school_year, ?, NOW()
                FROM schedules
                WHERE semester = ? AND school_year = ? AND status = 'active'";
        
        return $db->query($sql, [$performanceRating, $semester, $schoolYear]);
    }
}
