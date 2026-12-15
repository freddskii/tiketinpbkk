<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// ---- Public
$routes->get('/', 'EventController::home');
$routes->get('events', 'EventController::index');
$routes->get('events/(:segment)', 'EventController::show/$1');

// ---- Authentication
$routes->get('login', 'AuthController::login');
$routes->post('auth/login', 'AuthController::processLogin');
$routes->get('register', 'AuthController::register');
$routes->post('auth/register', 'AuthController::processRegister');
$routes->post('logout', 'AuthController::logout');
$routes->get('forgot-password', 'AuthController::forgot');
$routes->post('forgot-password', 'AuthController::processForgot');
$routes->get('reset-password/(:segment)', 'AuthController::reset/$1');
$routes->post('reset-password', 'AuthController::processReset');
$routes->get('profile', 'AuthController::profile', ['filter' => 'role']);
$routes->post('profile', 'AuthController::updateProfile', ['filter' => 'role']);

// ---- Payment gateway callback (no session; protected by its signature, CSRF-exempt in Filters.php)
$routes->post('webhooks/payment', 'PaymentController::webhook');

// ---- Customer
$routes->group('customer', ['filter' => 'role:customer'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::customer');
    $routes->get('profile', 'AuthController::profile');
    $routes->post('profile', 'AuthController::updateProfile');
    $routes->get('bookings', 'BookingController::index');
    $routes->post('bookings', 'BookingController::store');
    $routes->get('bookings/(:segment)', 'BookingController::show/$1');
    $routes->post('bookings/(:segment)/cancel', 'BookingController::cancel/$1');
    $routes->post('payments', 'PaymentController::create');
    $routes->get('payments/(:segment)', 'PaymentController::show/$1');
    $routes->post('payments/(:segment)/simulate', 'PaymentController::simulate/$1'); // sandbox "gateway"
    $routes->get('tickets', 'ETicketController::index');
    $routes->get('tickets/(:segment)/pdf', 'ETicketController::pdf/$1');
});

// ---- Check-in (organizer: own events, officer: assigned events, admin: all)
$routes->group('officer', ['filter' => 'role:officer,organizer,admin'], static function ($routes) {
    $routes->get('scan', 'ValidationController::scan');
    $routes->post('check-ins', 'ValidationController::checkIn');
    $routes->get('check-ins', 'ValidationController::history');
});

// ---- Management, shared by admin (all events) and organizer (own events, checked in the controllers)
foreach (['admin', 'organizer'] as $area) {
    $routes->group($area, ['filter' => "role:{$area}"], static function ($routes) use ($area) {
        $routes->get('dashboard', 'DashboardController::index');

        $routes->get('events', 'AdminEventController::index');
        $routes->get('events/new', 'AdminEventController::form');
        $routes->get('events/(:num)/edit', 'AdminEventController::form/$1');
        $routes->post('events', 'AdminEventController::save');
        $routes->put('events/(:num)', 'AdminEventController::save/$1');
        $routes->delete('events/(:num)', 'AdminEventController::archive/$1');
        $routes->get('events/(:num)/tickets', 'AdminEventController::tickets/$1');
        $routes->post('events/(:num)/tickets', 'AdminEventController::saveTicket/$1');
        $routes->put('events/(:num)/tickets/(:num)', 'AdminEventController::saveTicket/$1/$2');
        $routes->post('events/(:num)/officers', 'AdminEventController::addOfficer/$1');
        $routes->delete('events/(:num)/officers/(:num)', 'AdminEventController::removeOfficer/$1/$2');
        $routes->get('events/(:num)/reports', 'ReportController::event/$1');

        $routes->get('bookings', 'BookingController::adminIndex');
        $routes->get('payments', 'PaymentController::adminIndex');
        $routes->post('payments/(:num)/confirm', 'PaymentController::confirm/$1'); // manual confirmation
        $routes->get('e-tickets', 'ETicketController::adminIndex');
        $routes->get('reports', 'ReportController::index');
        $routes->get('reports/export/(:segment)/(:segment)', 'ReportController::export/$1/$2');
    });
}

$routes->group('admin', ['filter' => 'role:admin'], static function ($routes) {
    $routes->get('users', 'AdminController::users');
    $routes->post('users', 'AdminController::saveUser');
    $routes->put('users/(:num)', 'AdminController::saveUser/$1');
    $routes->get('event-categories', 'AdminController::categories');
    $routes->post('event-categories', 'AdminController::saveCategory');
    $routes->put('event-categories/(:num)', 'AdminController::saveCategory/$1');
    $routes->delete('event-categories/(:num)', 'AdminController::deleteCategory/$1');
    $routes->post('payments/(:num)/refund', 'PaymentController::refund/$1');
    $routes->get('settings', 'AdminController::settings');
    $routes->get('logs', 'AdminController::logs');
});
