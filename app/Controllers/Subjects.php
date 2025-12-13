<?php

namespace App\Controllers;

use App\Models\SubjectModel;

class Subjects extends BaseController
{
    protected $subjectModel;

    public function __construct()
    {
        $this->subjectModel = new SubjectModel();
    }

    public function index()
    {
        $data = [
            'title' => 'Subjects Management',
            'subjects' => $this->subjectModel->findAll()
        ];

        return view('subjects/index', $data);
    }

    public function create()
    {
        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }
        $data = ['title' => 'Add Subject'];
        return view('subjects/create', $data);
    }

    public function store()
    {
        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }
        $data = [
            'subject_code' => $this->request->getPost('subject_code'),
            'subject_name' => $this->request->getPost('subject_name'),
            'units' => $this->request->getPost('units'),
            'hours_per_week' => $this->request->getPost('hours_per_week'),
            'level' => $this->request->getPost('level')
        ];

        if ($this->subjectModel->insert($data)) {
            return redirect()->to(base_url('subjects'))->with('success', 'Subject added successfully!');
        } else {
            return redirect()->back()->with('error', 'Failed to add subject')->withInput();
        }
    }

    public function edit($id)
    {
        $subject = $this->subjectModel->find($id);

        if (!$subject) {
            return redirect()->to(base_url('subjects'))->with('error', 'Subject not found');
        }

        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }
        $data = [
            'title' => 'Edit Subject',
            'subject' => $subject
        ];

        // Allow POSTs to this edit page and forward them to update() so
        // a simple form posting to /subjects/edit/{id} works (case-insensitive method check).
        if (strtolower($this->request->getMethod()) === 'post') {
            return $this->update($id);
        }

        return view('subjects/edit', $data);
    }

    public function update($id)
    {
        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }
        $subject = $this->subjectModel->find($id);

        if (!$subject) {
            return redirect()->to(base_url('subjects'))->with('error', 'Subject not found');
        }

        $data = [
            'subject_code' => $this->request->getPost('subject_code'),
            'subject_name' => $this->request->getPost('subject_name'),
            'units' => $this->request->getPost('units'),
            'hours_per_week' => $this->request->getPost('hours_per_week'),
            'level' => $this->request->getPost('level')
        ];

        if ($this->subjectModel->update($id, $data)) {
            return redirect()->to(base_url('subjects'))->with('success', 'Subject updated successfully!');
        } else {
            return redirect()->back()->with('error', 'Failed to update subject')->withInput();
        }
    }

    public function delete($id)
    {
        if (!$this->currentUser || $this->currentUser['role'] !== 'admin') {
            return redirect()->to('/auth/login');
        }
        if ($this->subjectModel->delete($id)) {
            return redirect()->to('/subjects')->with('success', 'Subject deleted successfully!');
        } else {
            return redirect()->to('/subjects')->with('error', 'Failed to delete subject');
        }
    }
}
