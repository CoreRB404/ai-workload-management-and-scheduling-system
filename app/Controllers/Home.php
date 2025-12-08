<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        // Show landing page by default
        return view('landing');
    }
}
