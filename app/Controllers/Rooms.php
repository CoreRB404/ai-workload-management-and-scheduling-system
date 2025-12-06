<?php

namespace App\Controllers;

use App\Models\RoomModel;

class Rooms extends BaseController
{
    protected $roomModel;

    public function __construct()
    {
        $this->roomModel = new RoomModel();
    }

    public function index()
    {
        $data = [
            'title' => 'Rooms Management',
            'rooms' => $this->roomModel->findAll()
        ];

        return view('rooms/index', $data);
    }

    public function create()
    {
        $data = ['title' => 'Add Room'];
        return view('rooms/create', $data);
    }

    public function store()
    {
        $data = [
            'room_number' => $this->request->getPost('room_number'),
            'building' => $this->request->getPost('building'),
            'capacity' => $this->request->getPost('capacity'),
            'room_type' => $this->request->getPost('room_type'),
            'facilities' => $this->request->getPost('facilities'),
            'status' => $this->request->getPost('status')
        ];

        if ($this->roomModel->insert($data)) {
            return redirect()->to(base_url('rooms'))->with('success', 'Room added successfully!');
        } else {
            return redirect()->back()->with('error', 'Failed to add room')->withInput();
        }
    }

    public function edit($id)
    {
        $room = $this->roomModel->find($id);

        if (!$room) {
            return redirect()->to(base_url('rooms'))->with('error', 'Room not found');
        }

        $data = [
            'title' => 'Edit Room',
            'room' => $room
        ];

        return view('rooms/edit', $data);
    }

    public function update($id)
    {
        $room = $this->roomModel->find($id);

        if (!$room) {
            return redirect()->to(base_url('rooms'))->with('error', 'Room not found');
        }

        $data = [
            'room_number' => $this->request->getPost('room_number'),
            'building' => $this->request->getPost('building'),
            'capacity' => $this->request->getPost('capacity'),
            'room_type' => $this->request->getPost('room_type'),
            'facilities' => $this->request->getPost('facilities'),
            'status' => $this->request->getPost('status')
        ];

        if ($this->roomModel->update($id, $data)) {
            return redirect()->to(base_url('rooms'))->with('success', 'Room updated successfully!');
        } else {
            return redirect()->back()->with('error', 'Failed to update room')->withInput();
        }
    }

    public function delete($id)
    {
        if ($this->roomModel->delete($id)) {
            return redirect()->to('/rooms')->with('success', 'Room deleted successfully!');
        } else {
            return redirect()->to('/rooms')->with('error', 'Failed to delete room');
        }
    }
}
