<?php

namespace App\Models;

use CodeIgniter\Model;

class SectionModel extends Model
{
    protected $table = 'sections';
    protected $primaryKey = 'section_id';
    protected $allowedFields = [
        'section_code',
        'year_level',
        'course',
        'section_letter',
        'student_count',
        'status'
    ];

    // Get all sections with details
    public function getAllSections()
    {
        return $this->orderBy('year_level', 'ASC')
                   ->orderBy('course', 'ASC')
                   ->orderBy('section_letter', 'ASC')
                   ->findAll();
    }

    // Get sections by course
    public function getSectionsByCourse($course)
    {
        return $this->where('course', $course)
                   ->where('status', 'active')
                   ->orderBy('year_level', 'ASC')
                   ->orderBy('section_letter', 'ASC')
                   ->findAll();
    }

    // Get sections by year level
    public function getSectionsByYear($yearLevel)
    {
        return $this->where('year_level', $yearLevel)
                   ->where('status', 'active')
                   ->orderBy('course', 'ASC')
                   ->orderBy('section_letter', 'ASC')
                   ->findAll();
    }

    // Get active sections for dropdown
    public function getActiveSections()
    {
        return $this->where('status', 'active')
                   ->orderBy('year_level', 'ASC')
                   ->orderBy('course', 'ASC')
                   ->orderBy('section_letter', 'ASC')
                   ->findAll();
    }

    // Check if section code exists
    public function sectionExists($sectionCode, $excludeId = null)
    {
        $builder = $this->where('section_code', $sectionCode);
        if ($excludeId) {
            $builder->where('section_id !=', $excludeId);
        }
        return $builder->countAllResults() > 0;
    }
}