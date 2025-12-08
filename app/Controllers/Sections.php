<?php

namespace App\Controllers;

use App\Models\SectionModel;
use App\Models\SubjectModel;

class Sections extends BaseController
{
    protected $sectionModel;
    protected $subjectModel;

    public function __construct()
    {
        $this->sectionModel = new SectionModel();
        $this->subjectModel = new SubjectModel();
    }

    public function index()
    {
        $db = \Config\Database::connect();
        
        // Get sections with their assigned subjects
        $sections = $this->sectionModel->findAll();
        
        foreach ($sections as &$section) {
            $subjects = $db->table('section_subjects')
                ->select('subjects.*')
                ->join('subjects', 'subjects.id = section_subjects.subject_id')
                ->where('section_subjects.section_id', $section['id'])
                ->get()
                ->getResultArray();
            $section['subjects'] = $subjects;
        }
        
        $data = [
            'title' => 'Sections Management',
            'sections' => $sections,
            'all_subjects' => $this->subjectModel->findAll()
        ];

        return view('sections/index', $data);
    }

    public function create()
    {
        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }
        $data = ['title' => 'Add Section'];
        return view('sections/create', $data);
    }

    public function store()
    {
        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }
        $data = [
            'section_name' => $this->request->getPost('section_name'),
            'level' => $this->request->getPost('level'),
            'program' => $this->request->getPost('program'),
            'student_count' => $this->request->getPost('student_count'),
            'semester' => $this->request->getPost('semester'),
            'school_year' => $this->request->getPost('school_year')
        ];

        if ($this->sectionModel->insert($data)) {
            return redirect()->to(base_url('sections'))->with('success', 'Section added successfully!');
        } else {
            return redirect()->back()->with('error', 'Failed to add section')->withInput();
        }
    }

    public function edit($id)
    {
        $section = $this->sectionModel->find($id);

        if (!$section) {
            return redirect()->to(base_url('sections'))->with('error', 'Section not found');
        }

        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }
        $data = [
            'title' => 'Edit Section',
            'section' => $section
        ];

        return view('sections/edit', $data);
    }

    public function update($id)
    {
        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }
        $section = $this->sectionModel->find($id);

        if (!$section) {
            return redirect()->to(base_url('sections'))->with('error', 'Section not found');
        }

        $data = [
            'section_name' => $this->request->getPost('section_name'),
            'level' => $this->request->getPost('level'),
            'program' => $this->request->getPost('program'),
            'student_count' => $this->request->getPost('student_count'),
            'semester' => $this->request->getPost('semester'),
            'school_year' => $this->request->getPost('school_year')
        ];

        if ($this->sectionModel->update($id, $data)) {
            return redirect()->to(base_url('sections'))->with('success', 'Section updated successfully!');
        } else {
            return redirect()->back()->with('error', 'Failed to update section')->withInput();
        }
    }

    public function delete($id)
    {
        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }
        if ($this->sectionModel->delete($id)) {
            return redirect()->to('/sections')->with('success', 'Section deleted successfully!');
        } else {
            return redirect()->to('/sections')->with('error', 'Failed to delete section');
        }
    }
    
    public function assignSubjects($sectionId)
    {
        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return redirect()->back()->with('error', 'Invalid request method');
        }
        
        $subjectIds = $this->request->getPost('subject_ids');
        
        if (!$subjectIds) {
            $subjectIds = [];
        }
        
        $db = \Config\Database::connect();
        
        // Delete existing assignments
        $db->table('section_subjects')->where('section_id', $sectionId)->delete();
        
        // Insert new assignments
        foreach ($subjectIds as $subjectId) {
            $db->table('section_subjects')->insert([
                'section_id' => $sectionId,
                'subject_id' => $subjectId
            ]);
        }
        
        return redirect()->to('/sections')->with('success', 'Subjects assigned successfully!');
    }
}
