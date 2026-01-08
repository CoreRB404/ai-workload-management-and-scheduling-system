<?php

namespace App\Models;

use CodeIgniter\Model;

class ScheduleModel extends Model
{
    protected $table = 'schedules';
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
        'status',
        'ai_generated',
        'confidence_score'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    // Validation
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
    protected $cleanValidationRules = true;

    public function getScheduleWithDetails($scheduleId)
    {
        return $this->select('schedules.*, 
                             teachers.first_name, teachers.last_name, teachers.employee_id,
                             subjects.subject_code, subjects.subject_name,
                             sections.section_name, sections.level, sections.program,
                             rooms.room_number, rooms.building')
                    ->join('teachers', 'teachers.id = schedules.teacher_id')
                    ->join('subjects', 'subjects.id = schedules.subject_id')
                    ->join('sections', 'sections.id = schedules.section_id')
                    ->join('rooms', 'rooms.id = schedules.room_id')
                    ->where('schedules.id', $scheduleId)
                    ->first();
    }

    public function getSchedulesBySemester($semester, $schoolYear, $status = 'active')
    {
        return $this->select('schedules.*, 
                             teachers.first_name, teachers.last_name,
                             subjects.subject_code, subjects.subject_name,
                             sections.section_name, sections.level, sections.program,
                             rooms.room_number')
                    ->join('teachers', 'teachers.id = schedules.teacher_id')
                    ->join('subjects', 'subjects.id = schedules.subject_id')
                    ->join('sections', 'sections.id = schedules.section_id')
                    ->join('rooms', 'rooms.id = schedules.room_id')
                    ->where('schedules.semester', $semester)
                    ->where('schedules.school_year', $schoolYear)
                    ->where('schedules.status', $status)
                    ->orderBy('schedules.day_of_week')
                    ->orderBy('schedules.start_time')
                    ->findAll();
    }

    public function getTeacherSchedule($teacherId, $semester, $schoolYear)
    {
        return $this->select('schedules.*, 
                             subjects.subject_code, subjects.subject_name,
                             sections.section_name, sections.level, sections.program,
                             rooms.room_number')
                    ->join('subjects', 'subjects.id = schedules.subject_id')
                    ->join('sections', 'sections.id = schedules.section_id')
                    ->join('rooms', 'rooms.id = schedules.room_id')
                    ->where('schedules.teacher_id', $teacherId)
                    ->where('schedules.semester', $semester)
                    ->where('schedules.school_year', $schoolYear)
                    ->where('schedules.status', 'active')
                    ->orderBy('schedules.day_of_week')
                    ->orderBy('schedules.start_time')
                    ->findAll();
    }

    public function checkConflicts($data, $excludeId = null)
    {
        $conflicts = [];
        
        // Check teacher conflict
        $teacherConflict = $this->checkTeacherConflict(
            $data['teacher_id'],
            $data['day_of_week'],
            $data['start_time'],
            $data['end_time'],
            $data['semester'],
            $data['school_year'],
            $excludeId
        );
        if (!$teacherConflict) {
            $conflicts[] = 'Teacher has a schedule conflict at this time';
        }
        
        // Check room conflict
        $roomModel = new RoomModel();
        $roomConflict = $roomModel->checkRoomAvailability(
            $data['room_id'],
            $data['day_of_week'],
            $data['start_time'],
            $data['end_time'],
            $data['semester'],
            $data['school_year'],
            $excludeId
        );
        if (!$roomConflict) {
            $conflicts[] = 'Room is already booked at this time';
        }
        
        // Check section conflict
        $sectionModel = new SectionModel();
        $sectionConflict = $sectionModel->checkSectionAvailability(
            $data['section_id'],
            $data['day_of_week'],
            $data['start_time'],
            $data['end_time'],
            $data['semester'],
            $data['school_year'],
            $excludeId
        );
        if (!$sectionConflict) {
            $conflicts[] = 'Section has a schedule conflict at this time';
        }
        
        return $conflicts;
    }

    private function checkTeacherConflict($teacherId, $dayOfWeek, $startTime, $endTime, $semester, $schoolYear, $excludeScheduleId = null)
    {
        $builder = $this->builder();
        
        $builder->where('teacher_id', $teacherId)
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

    public function archiveSchedules($semester, $schoolYear)
    {
        return $this->where('semester', $semester)
                    ->where('school_year', $schoolYear)
                    ->set(['status' => 'archived'])
                    ->update();
    }

    public function activateDraftSchedules($semester, $schoolYear)
    {
        return $this->where('semester', $semester)
                    ->where('school_year', $schoolYear)
                    ->where('status', 'draft')
                    ->set(['status' => 'active'])
                    ->update();
    }
}
