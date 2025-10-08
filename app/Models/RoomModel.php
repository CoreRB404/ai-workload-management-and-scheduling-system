<?php

namespace App\Models;

use CodeIgniter\Model;

class RoomModel extends Model
{
    protected $table = 'rooms';
    protected $primaryKey = 'room_id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = ['room_name', 'capacity', 'type'];

    // Validation
    protected $validationRules = [
        'room_name' => 'required|min_length[2]|max_length[50]',
        'capacity' => 'required|integer|greater_than[0]|less_than[500]',
        'type' => 'required|in_list[classroom,lab,hall]'
    ];

    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    // Get rooms by type
    public function getRoomsByType($type)
    {
        return $this->where('type', $type)->findAll();
    }

    // Get available rooms for specific time slot
    public function getAvailableRooms($dayOfWeek, $timeSlot, $excludeRoomId = null)
    {
        $builder = $this->db->table('rooms r');
        $builder->select('r.*');
        $builder->join('schedules s', 'r.room_id = s.room_id AND s.day_of_week = "' . $dayOfWeek . '" AND s.time_slot = "' . $timeSlot . '"', 'left');
        $builder->where('s.room_id IS NULL');
        
        if ($excludeRoomId) {
            $builder->where('r.room_id !=', $excludeRoomId);
        }
        
        return $builder->get()->getResultArray();
    }

    // Get room utilization
    public function getRoomUtilization($roomId = null)
    {
        $builder = $this->db->table('rooms r');
        $builder->select('r.room_id, r.room_name, r.capacity, r.type, COUNT(s.schedule_id) as scheduled_slots');
        $builder->join('schedules s', 's.room_id = r.room_id', 'left');
        
        if ($roomId) {
            $builder->where('r.room_id', $roomId);
        }
        
        $builder->groupBy('r.room_id');
        $rooms = $builder->get()->getResultArray();
        
        // Calculate utilization percentages
        // Assuming 6 days * 8 time slots per day = 48 possible slots per week
        $maxSlotsPerWeek = 48;
        
        foreach ($rooms as &$room) {
            $room['max_slots'] = $maxSlotsPerWeek;
            $room['usage_percentage'] = $room['scheduled_slots'] > 0 
                ? round(($room['scheduled_slots'] / $maxSlotsPerWeek) * 100, 1) 
                : 0;
            $room['available_slots'] = $maxSlotsPerWeek - $room['scheduled_slots'];
        }
        
        return $rooms;
    }

    // Check if room is available
    public function isRoomAvailable($roomId, $dayOfWeek, $timeSlot)
    {
        $builder = $this->db->table('schedules');
        $builder->where([
            'room_id' => $roomId,
            'day_of_week' => $dayOfWeek,
            'time_slot' => $timeSlot
        ]);
        
        return $builder->countAllResults() === 0;
    }
}