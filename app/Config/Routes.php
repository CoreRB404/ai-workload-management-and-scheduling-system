<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');

// Dashboard
$routes->get('/dashboard', 'Dashboard::index');
$routes->match(['get', 'post'], '/dashboard/generate', 'Dashboard::generateSchedule');
$routes->get('/dashboard/test-generate', 'Dashboard::testGenerate');
$routes->get('/dashboard/drafts', 'Dashboard::viewDrafts');
$routes->post('/dashboard/activate-drafts', 'Dashboard::activateDrafts');
$routes->post('/dashboard/delete-drafts', 'Dashboard::deleteDrafts');
// Train ML model from web UI
$routes->post('/dashboard/train', 'Dashboard::trainModel');

// Teachers
$routes->get('/teachers', 'Teachers::index');
$routes->match(['get', 'post'], '/teachers/create', 'Teachers::create');
$routes->post('/teachers/store', 'Teachers::store');
$routes->match(['get', 'post'], '/teachers/edit/(:num)', 'Teachers::edit/$1');
$routes->get('/teachers/delete/(:num)', 'Teachers::delete/$1');
$routes->get('/teachers/schedule/(:num)', 'Teachers::schedule/$1');
// Accept POSTs to update endpoint for backwards compatibility
$routes->post('/teachers/update/(:num)', 'Teachers::update/$1');
$routes->get('/teachers/update/(:num)', 'Teachers::edit/$1');

// Subjects
$routes->get('/subjects', 'Subjects::index');
$routes->match(['get', 'post'], '/subjects/create', 'Subjects::create');
$routes->match(['get', 'post'], '/subjects/edit/(:num)', 'Subjects::edit/$1');
$routes->get('/subjects/delete/(:num)', 'Subjects::delete/$1');
// Accept POSTs to update endpoint for backwards compatibility
$routes->post('/subjects/update/(:num)', 'Subjects::update/$1');
$routes->get('/subjects/update/(:num)', 'Subjects::edit/$1');

// Rooms
$routes->get('/rooms', 'Rooms::index');
$routes->match(['get', 'post'], '/rooms/create', 'Rooms::create');
$routes->match(['get', 'post'], '/rooms/edit/(:num)', 'Rooms::edit/$1');
$routes->get('/rooms/delete/(:num)', 'Rooms::delete/$1');
// Accept POSTs to update endpoint for backwards compatibility
$routes->post('/rooms/update/(:num)', 'Rooms::update/$1');
$routes->get('/rooms/update/(:num)', 'Rooms::edit/$1');

// Sections
$routes->get('/sections', 'Sections::index');
$routes->match(['get', 'post'], '/sections/create', 'Sections::create');
$routes->match(['get', 'post'], '/sections/edit/(:num)', 'Sections::edit/$1');
$routes->get('/sections/delete/(:num)', 'Sections::delete/$1');
$routes->post('/sections/assign/(:num)', 'Sections::assignSubjects/$1');

// Schedules
$routes->get('/schedules', 'Schedules::index');
$routes->match(['get', 'post'], '/schedules/create', 'Schedules::create');
$routes->match(['get','post'], '/schedules/request', 'Schedules::request');
$routes->match(['get', 'post'], '/schedules/edit/(:num)', 'Schedules::edit/$1');
$routes->get('/schedules/view/(:num)', 'Schedules::view/$1');
$routes->get('/schedules/delete/(:num)', 'Schedules::delete/$1');
$routes->post('/schedules/activate', 'Schedules::activate');
$routes->post('/schedules/optimize', 'Schedules::optimize');
$routes->get('/schedules/calendar', 'Schedules::calendar');
// Scan active schedules for conflicts (teacher/room/section overlaps)
$routes->get('/schedules/scanConflicts', 'Schedules::scanConflicts');
// Export schedules as PDF
$routes->get('/schedules/exportPdf', 'Schedules::exportPdf');
// Archive active schedules (append to historical CSV and delete)
$routes->post('/schedules/archiveAll', 'Schedules::archiveAll');
// Admin: delete all active schedules for a semester/school year
$routes->post('/schedules/deleteAllActive', 'Schedules::deleteAllActive');
// Approvals (Program Chair actions)
$routes->post('/schedules/approve/(:num)', 'Schedules::approve/$1');
$routes->post('/schedules/approveAll', 'Schedules::approveAll');

// Auth
$routes->match(['get', 'post'], '/auth/login', 'Auth::login');
$routes->get('/auth/logout', 'Auth::logout');

// User management (admin)
$routes->get('/users', 'Users::index');
$routes->match(['get', 'post'], '/users/create', 'Users::create');
$routes->match(['get', 'post'], '/users/edit/(:num)', 'Users::edit/$1');
$routes->post('/users/edit/(:num)', 'Users::update/$1');
$routes->post('/users/update/(:num)', 'Users::update/$1');
$routes->get('/users/update/(:num)', 'Users::edit/$1');
$routes->get('/users/delete/(:num)', 'Users::delete/$1');
// Bulk-create user accounts for existing teachers
$routes->post('/users/seed-teachers', 'Users::seedTeachers');
// Temporary debug update route (development only) - secured by dev_key in writable/debug_user_edit_key.txt

// Chatbot
$routes->get('/chatbot', 'Chatbot::index');
$routes->post('/chatbot/chat', 'Chatbot::chat');

// Dev tools (local only)
$routes->get('/devtools/dbstatus', 'DevTools::dbStatus');
$routes->get('/devtools/test-insert-user', 'DevTools::testInsertUser');
$routes->match(['get','post'],'/devtools/simulate-create', 'DevTools::simulateCreate');
