<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Default route - redirect to login
$routes->get('/', 'Home::index');

// Authentication Routes
$routes->group('auth', function($routes) {
    $routes->get('login', 'Auth::login');
    $routes->post('login', 'Auth::login');
    $routes->get('register', 'Auth::register');
    $routes->post('register', 'Auth::register');
    $routes->get('logout', 'Auth::logout');
});

// Admin Routes
$routes->group('admin', function($routes) {
    $routes->get('dashboard', 'AdminController::dashboard');
    
    // Admin Profile
    $routes->get('profile', 'AdminController::profile');
    $routes->post('profile', 'AdminController::profile');
    
    // Teacher Management
    $routes->get('teachers', 'AdminController::teachers');
    $routes->get('add-teacher', 'AdminController::addTeacher');
    $routes->post('add-teacher', 'AdminController::addTeacher');
    $routes->get('edit-teacher/(:num)', 'AdminController::editTeacher/$1');
    $routes->post('edit-teacher/(:num)', 'AdminController::editTeacher/$1');
    $routes->get('delete-teacher/(:num)', 'AdminController::deleteTeacher/$1');
    
    // Class Management
    $routes->get('classes', 'AdminController::classes');
    $routes->get('add-class', 'AdminController::addClass');
    $routes->post('add-class', 'AdminController::addClass');
    $routes->get('edit-class/(:num)', 'AdminController::editClass/$1');
    $routes->post('edit-class/(:num)', 'AdminController::editClass/$1');
    $routes->get('delete-class/(:num)', 'AdminController::deleteClass/$1');
    
    // Room Management
    $routes->get('rooms', 'AdminController::rooms');
    $routes->get('add-room', 'AdminController::addRoom');
    $routes->post('add-room', 'AdminController::addRoom');
    $routes->get('edit-room/(:num)', 'AdminController::editRoom/$1');
    $routes->post('edit-room/(:num)', 'AdminController::editRoom/$1');
    $routes->get('delete-room/(:num)', 'AdminController::deleteRoom/$1');
    
    // Section Management
    $routes->get('sections', 'AdminController::sections');
    $routes->get('add-section', 'AdminController::addSection');
    $routes->post('add-section', 'AdminController::addSection');
    $routes->get('edit-section/(:num)', 'AdminController::editSection/$1');
    $routes->post('edit-section/(:num)', 'AdminController::editSection/$1');
    $routes->get('delete-section/(:num)', 'AdminController::deleteSection/$1');
    
    // Schedule Management
    $routes->get('schedules', 'AdminController::schedules');
    $routes->get('generate-schedule', 'AdminController::generateSchedule');
    $routes->post('generate-schedule', 'AdminController::generateSchedule');
    $routes->get('add-schedule', 'AdminController::addSchedule');
    $routes->post('add-schedule', 'AdminController::addSchedule');
    $routes->get('edit-schedule/(:num)', 'AdminController::editSchedule/$1');
    $routes->post('edit-schedule/(:num)', 'AdminController::editSchedule/$1');
    $routes->get('delete-schedule/(:num)', 'AdminController::deleteSchedule/$1');
    $routes->get('export-schedules', 'AdminController::exportSchedules');

    // Workload Balancing
    $routes->get('balance-workload', 'AdminController::balanceTeacherWorkload');
    $routes->post('balance-workload', 'AdminController::balanceTeacherWorkload');
    $routes->get('balance-workload-preview', 'AdminController::balanceWorkloadPreview');
    
    // Conflict Detection and Resolution
    $routes->get('test-conflict-route', 'AdminController::testConflictRoute');
    $routes->get('analyze-conflicts', 'AdminController::analyzeConflicts');
    $routes->post('fix-conflicts', 'AdminController::fixConflicts');
    
    // Reports
    $routes->get('reports', 'AdminController::reports');
});

// Teacher Routes
$routes->group('teacher', function($routes) {
    $routes->get('dashboard', 'TeacherController::dashboard');
    $routes->get('schedule', 'TeacherController::schedule');
    $routes->get('profile', 'TeacherController::profile');
    $routes->post('profile', 'TeacherController::profile');
    $routes->get('availability', 'TeacherController::availability');
    $routes->post('availability', 'TeacherController::availability');
    $routes->get('request-change', 'TeacherController::requestChange');
    $routes->post('request-change', 'TeacherController::requestChange');
});

// Export Routes
$routes->group('export', function($routes) {
    $routes->get('scheduleAsPDF', 'ExportController::scheduleAsPDF');
    $routes->get('scheduleAsPDF/(:num)', 'ExportController::scheduleAsPDF/$1');
    $routes->get('reportsAsPDF', 'ExportController::reportsAsPDF');
});

// Staff Routes
$routes->group('staff', function($routes) {
    $routes->get('dashboard', 'StaffController::dashboard');
    $routes->get('rooms', 'StaffController::rooms');
    $routes->get('room-schedule/(:num)', 'StaffController::roomSchedule/$1');
    $routes->get('attendance', 'StaffController::attendance');
    $routes->post('attendance', 'StaffController::attendance');
    $routes->get('resources', 'StaffController::resources');
    $routes->get('reports', 'StaffController::reports');
});
