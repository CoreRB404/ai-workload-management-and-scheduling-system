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

// Teachers
$routes->get('/teachers', 'Teachers::index');
$routes->match(['get', 'post'], '/teachers/create', 'Teachers::create');
$routes->match(['get', 'post'], '/teachers/edit/(:num)', 'Teachers::edit/$1');
$routes->get('/teachers/delete/(:num)', 'Teachers::delete/$1');
$routes->get('/teachers/schedule/(:num)', 'Teachers::schedule/$1');

// Subjects
$routes->get('/subjects', 'Subjects::index');
$routes->match(['get', 'post'], '/subjects/create', 'Subjects::create');
$routes->match(['get', 'post'], '/subjects/edit/(:num)', 'Subjects::edit/$1');
$routes->get('/subjects/delete/(:num)', 'Subjects::delete/$1');

// Rooms
$routes->get('/rooms', 'Rooms::index');
$routes->match(['get', 'post'], '/rooms/create', 'Rooms::create');
$routes->match(['get', 'post'], '/rooms/edit/(:num)', 'Rooms::edit/$1');
$routes->get('/rooms/delete/(:num)', 'Rooms::delete/$1');

// Sections
$routes->get('/sections', 'Sections::index');
$routes->match(['get', 'post'], '/sections/create', 'Sections::create');
$routes->match(['get', 'post'], '/sections/edit/(:num)', 'Sections::edit/$1');
$routes->get('/sections/delete/(:num)', 'Sections::delete/$1');
$routes->post('/sections/assign/(:num)', 'Sections::assignSubjects/$1');

// Schedules
$routes->get('/schedules', 'Schedules::index');
$routes->match(['get', 'post'], '/schedules/create', 'Schedules::create');
$routes->get('/schedules/view/(:num)', 'Schedules::view/$1');
$routes->get('/schedules/delete/(:num)', 'Schedules::delete/$1');
$routes->post('/schedules/activate', 'Schedules::activate');
$routes->post('/schedules/optimize', 'Schedules::optimize');
$routes->get('/schedules/calendar', 'Schedules::calendar');
