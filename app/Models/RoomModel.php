<?php

namespace App\Models;

use CodeIgniter\Model;

class RoomModel extends Model
{
    protected $table = 'rooms';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'room_number',
        'building',
        'capacity',
        'room_type',
        'facilities',
        'status'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    // Validation
    protected $validationRules = [
        'room_number' => 'required|is_unique[rooms.room_number]|max_length[50]',
        'building' => 'required|max_length[100]',
        'capacity' => 'required|integer',
        'room_type' => 'in_list[lecture,laboratory,mixed]',
        'status' => 'in_list[available,maintenance,unavailable]'
    ];

    protected $validationMessages = [];
    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    public function getAvailableRooms()
    {
        return $this->where('status', 'available')->findAll();
    }

    public function getRoomsByType($type)
    {
        return $this->where('room_type', $type)
                    ->where('status', 'available')
                    ->findAll();
    }

    public function checkRoomAvailability($roomId, $dayOfWeek, $startTime, $endTime, $semester, $schoolYear, $excludeScheduleId = null)
    {
        $db = \Config\Database::connect();
        $builder = $db->table('schedules');
        
        $builder->where('room_id', $roomId)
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
