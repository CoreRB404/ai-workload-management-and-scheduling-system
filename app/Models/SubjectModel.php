<?php

namespace App\Models;

use CodeIgniter\Model;

class SubjectModel extends Model
{
    protected $table = 'subjects';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'subject_code',
        'subject_name',
        'units',
        'hours_per_week',
        'level'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    // Validation
    protected $validationRules = [
        'subject_code' => 'required|is_unique[subjects.subject_code]|max_length[20]',
        'subject_name' => 'required|max_length[255]',
        'units' => 'required|integer',
        'hours_per_week' => 'required|integer',
        'level' => 'required|max_length[50]'
    ];

    protected $validationMessages = [
        'subject_code' => [
            'required' => 'Subject code is required',
            'is_unique' => 'Subject code already exists'
        ],
        'subject_name' => [
            'required' => 'Subject name is required'
        ]
    ];

    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    public function getSubjectsByLevel($level)
    {
        return $this->where('level', $level)->findAll();
    }

    public function searchSubjects($keyword)
    {
        return $this->like('subject_code', $keyword)
                    ->orLike('subject_name', $keyword)
                    ->findAll();
    }
}
