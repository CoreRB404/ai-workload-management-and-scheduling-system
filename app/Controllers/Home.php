<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        // Always redirect to login page when visiting the home page
        return redirect()->to('/auth/login');
    }
}
