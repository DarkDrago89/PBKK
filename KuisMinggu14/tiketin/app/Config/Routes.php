<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 *
 * Ringkasan hak akses (AuthFilter, PRD §3):
 *   publik                       : beranda, katalog & detail event, login, register
 *   auth:customer                : checkout, booking, pembayaran, e-ticket
 *   auth:admin,organizer         : /manage  (organizer hanya data event miliknya)
 *   auth:admin                   : /admin   (pengguna, kategori, audit log)
 *   auth:officer,admin,organizer : /officer (scan QR & check-in event yang ditugaskan)
 *   tanpa sesi (signature HMAC)  : POST /webhooks/payment
 */

// ---------------------------------------------------------------
// Publik
// ---------------------------------------------------------------
$routes->get('/', 'Home::index');
$routes->get('events', 'EventController::index');
$routes->get('events/(:segment)', 'EventController::show/$1');

// ---------------------------------------------------------------
// Authentication (FR-001 s.d. FR-003)
// ---------------------------------------------------------------
$routes->group('', ['filter' => 'guest'], static function ($routes) {
    $routes->get('login', 'AuthController::login');
    $routes->post('login', 'AuthController::processLogin');
    $routes->get('register', 'AuthController::register');
    $routes->post('register', 'AuthController::processRegister');
});
$routes->post('logout', 'AuthController::logout', ['filter' => 'auth']);

$routes->group('profile', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'ProfileController::index');
    $routes->post('/', 'ProfileController::update');
    $routes->post('password', 'ProfileController::password');
});

// ---------------------------------------------------------------
// Customer (FR-026 s.d. FR-051)
// ---------------------------------------------------------------
$routes->get('checkout/(:segment)', 'Customer\BookingController::checkout/$1', ['filter' => 'auth:customer']);

$routes->group('customer', ['filter' => 'auth:customer', 'namespace' => 'App\Controllers\Customer'], static function ($routes) {
    $routes->get('/', 'DashboardController::index');
    $routes->get('bookings', 'BookingController::index');
    $routes->post('bookings', 'BookingController::store');
    $routes->get('bookings/(:segment)', 'BookingController::show/$1');
    $routes->post('bookings/(:segment)/cancel', 'BookingController::cancel/$1');
    $routes->post('bookings/(:segment)/pay', 'PaymentController::create/$1');
    $routes->get('tickets', 'TicketController::index');
    $routes->get('tickets/(:segment)/pdf', 'TicketController::pdf/$1');
    $routes->get('tickets/(:segment)', 'TicketController::show/$1');
});

// ---------------------------------------------------------------
// Payment gateway: simulator TiketPay Sandbox + webhook
// ---------------------------------------------------------------
$routes->get('sandbox/pay/(:segment)', 'SandboxGatewayController::show/$1', ['filter' => 'auth:customer']);
$routes->post('sandbox/pay/(:segment)', 'SandboxGatewayController::process/$1', ['filter' => 'auth:customer']);
// Webhook tidak memakai sesi login; keamanannya: signature HMAC + cek nominal + idempotensi.
$routes->post('webhooks/payment', 'WebhookController::payment');

// ---------------------------------------------------------------
// Management Portal: Super Admin & Event Organizer
// ---------------------------------------------------------------
$routes->group('manage', ['filter' => 'auth:admin,organizer', 'namespace' => 'App\Controllers\Manage'], static function ($routes) {
    $routes->get('/', 'DashboardController::index');

    // Event Management (FR-008 s.d. FR-015)
    $routes->get('events', 'EventController::index');
    $routes->get('events/new', 'EventController::new');
    $routes->post('events', 'EventController::create');
    $routes->get('events/(:num)', 'EventController::show/$1');
    $routes->get('events/(:num)/edit', 'EventController::edit/$1');
    $routes->put('events/(:num)', 'EventController::update/$1');
    $routes->delete('events/(:num)', 'EventController::delete/$1');
    $routes->post('events/(:num)/status', 'EventController::status/$1');
    $routes->get('events/(:num)/participants', 'EventController::participants/$1');

    // Ticket Management (FR-018 s.d. FR-025)
    $routes->post('events/(:num)/tickets', 'TicketCategoryController::create/$1');
    $routes->put('tickets/(:num)', 'TicketCategoryController::update/$1');
    $routes->delete('tickets/(:num)', 'TicketCategoryController::delete/$1');

    // Penugasan Ticket Officer ke event
    $routes->post('events/(:num)/officers', 'EventController::assignOfficer/$1');
    $routes->delete('events/(:num)/officers/(:num)', 'EventController::removeOfficer/$1/$2');

    // Transaksi
    $routes->get('bookings', 'BookingController::index');
    $routes->get('bookings/(:segment)', 'BookingController::show/$1');
    $routes->post('bookings/(:segment)/verify', 'BookingController::verify/$1', ['filter' => 'auth:admin']);
    $routes->post('bookings/(:segment)/refund', 'BookingController::refund/$1', ['filter' => 'auth:admin']);
    $routes->get('payments', 'BookingController::payments');

    // Reporting (FR-061 s.d. FR-068)
    $routes->get('reports', 'ReportController::index');
    $routes->get('reports/(:segment)/(xlsx|pdf)', 'ReportController::export/$1/$2');
    $routes->get('reports/(:segment)', 'ReportController::show/$1');
});

// ---------------------------------------------------------------
// Super Admin saja
// ---------------------------------------------------------------
$routes->group('admin', ['filter' => 'auth:admin', 'namespace' => 'App\Controllers\Admin'], static function ($routes) {
    $routes->get('users', 'UserController::index');
    $routes->get('users/new', 'UserController::new');
    $routes->post('users', 'UserController::create');
    $routes->get('users/(:num)/edit', 'UserController::edit/$1');
    $routes->put('users/(:num)', 'UserController::update/$1');
    $routes->post('users/(:num)/toggle', 'UserController::toggle/$1');

    $routes->get('categories', 'CategoryController::index');
    $routes->post('categories', 'CategoryController::create');
    $routes->put('categories/(:num)', 'CategoryController::update/$1');
    $routes->delete('categories/(:num)', 'CategoryController::delete/$1');

    $routes->get('logs', 'LogController::activity');
    $routes->get('payment-logs', 'LogController::payments');
});

// ---------------------------------------------------------------
// Ticket Officer: validasi QR (FR-052 s.d. FR-060)
// ---------------------------------------------------------------
$routes->group('officer', ['filter' => 'auth:officer,admin,organizer'], static function ($routes) {
    $routes->get('/', 'OfficerController::index');
    $routes->get('scan/(:num)', 'OfficerController::scan/$1');
    $routes->post('scan/(:num)', 'OfficerController::checkIn/$1');
});
