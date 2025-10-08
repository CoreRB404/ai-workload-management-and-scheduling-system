<?php

namespace App\Models;

use CodeIgniter\Model;

class ClassModel extends Model
{
	protected $table = 'classes';
	protected $primaryKey = 'class_id';
	protected $allowedFields = [
		'class_name',
		'subject',
		'hours_per_week',
		'preferred_time',
		'teacher_id',
		'room_id'
	];

	// Get all classes with their schedule details
	public function getClassesWithSchedules()
	{
		$builder = $this->db->table('classes c');
		$builder->select('c.*,
			COUNT(s.schedule_id) as schedule_count');
		$builder->join('schedules s', 's.class_id = c.class_id', 'left');
		$builder->groupBy('c.class_id');
		$builder->orderBy('c.class_id', 'ASC');
		return $builder->get()->getResultArray();
	}

	// Get unscheduled classes for a specific day
	public function getUnscheduledClassesForDay($day)
	{
		$builder = $this->db->table('classes c');
		$builder->select('c.*');
		$builder->join('schedules s', 's.class_id = c.class_id AND s.day_of_week = ' . $this->db->escape($day), 'left');
		$builder->where('s.class_id IS NULL');
		return $builder->get()->getResultArray();
	}

	// Get all unscheduled classes for the whole semester
	public function getUnscheduledClasses()
	{
		$builder = $this->db->table('classes c');
		$builder->select('c.*');
		$builder->join('schedules s', 's.class_id = c.class_id', 'left');
		$builder->where('s.class_id IS NULL');
		return $builder->get()->getResultArray();
	}

	// Add other custom methods as needed
}
