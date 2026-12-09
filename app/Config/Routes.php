<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'PublicSite\HomeController::index');
$routes->get('events', 'PublicSite\HomeController::index');
$routes->get('events/([a-z0-9-]+)', 'PublicSite\HomeController::detail/$1');
$routes->get('event-posters/([a-f0-9]{32}\.webp)', 'PublicSite\HomeController::poster/$1');
$routes->get('event-posters/([a-f0-9]{32}\.webp)/thumbnail', 'PublicSite\HomeController::poster/$1/thumbnail');
$routes->post('checkout/select/([a-z0-9-]+)', 'BookingController::select/$1');
$routes->post('webhooks/payment', 'PaymentWebhook::midtrans');
$routes->group('customer', ['filter' => 'account:customer'], static function (RouteCollection $routes): void {
    $routes->get('tickets', 'ETicketController::index');
    $routes->get('tickets/(:num)', 'ETicketController::show/$1');
    $routes->get('tickets/(:num)/qr', 'ETicketController::qr/$1');
    $routes->get('tickets/(:num)/pdf', 'ETicketController::pdf/$1');
    $routes->get('checkout/([a-z0-9-]+)', 'BookingController::checkout/$1');
    $routes->get('bookings', 'BookingController::index');
    $routes->post('bookings', 'BookingController::create');
    $routes->get('payments', 'BookingController::payments');
    $routes->get('bookings/(:segment)', 'BookingController::show/$1');
    $routes->get('bookings/(:segment)/payment', 'BookingController::paymentPage/$1');
    $routes->get('bookings/(:segment)/receipt', 'BookingController::receipt/$1');
    $routes->post('bookings/(:segment)/payments', 'BookingController::initiate/$1');
    $routes->post('bookings/(:segment)/payment/refresh', 'BookingController::refresh/$1');
    $routes->post('bookings/(:segment)/cancel', 'BookingController::cancel/$1');
    foreach (['success', 'failure'] as $result) {
        $routes->post("bookings/(:segment)/simulation/(:num)/$result", 'BookingController::simulate/$1/$2/' . $result);
    }
});
foreach (['admin', 'organizer'] as $role) {
    $routes->group($role, ['filter' => "account:$role"], static function (RouteCollection $routes) use ($role): void {
        $routes->get('reports', 'ReportsController::index');
        $routes->get('reports/(sales|revenue|bookings|payments|events|attendance|participants)', 'ReportsController::show/$1');
        $routes->get('reports/(sales|revenue|bookings|payments|events|attendance|participants)/(csv|pdf)', 'ReportsController::show/$1/$2');
        $routes->get('bookings', 'BookingController::index');
        $routes->get('bookings/(:segment)', 'BookingController::show/$1');
        $routes->get('payments', 'BookingController::payments');
        if ($role === 'admin') {
            $routes->get('payments/(:num)', 'BookingController::adminPayment/$1');
            $routes->post('payments/(:num)/refresh', 'BookingController::adminRefresh/$1');
            $routes->post('bookings/(:segment)/expire', 'BookingController::adminExpire/$1');
        }
    });
}
$routes->get('login', 'AccountsController::loginForm', ['filter' => 'account:guest']);
$routes->get('register', 'AccountsController::registerForm', ['filter' => 'account:guest']);
$routes->post('auth/login', 'AccountsController::login', ['filter' => 'account:guest']);
$routes->post('auth/register', 'AccountsController::register', ['filter' => 'account:guest']);
$routes->post('logout', 'AccountsController::logout', ['filter' => 'account']);
$routes->group('profile', ['filter' => 'account'], static function (RouteCollection $routes): void {
    $routes->get('', 'AccountsController::profile');
    $routes->post('update', 'AccountsController::updateProfile');
    $routes->post('password', 'AccountsController::password');
});
foreach (['admin', 'organizer', 'officer', 'customer'] as $role) {
    $routes->get("$role/dashboard", 'PortalController::index', ['filter' => "account:$role"]);
}
foreach (['admin', 'organizer', 'officer'] as $role) {
    $routes->group("$role/attendance", ['filter' => "account:$role"], static function (RouteCollection $routes) use ($role): void {
        $routes->get('', 'AttendanceController::index');
        $routes->get('(:num)', 'AttendanceController::event/$1');
        if ($role === 'officer') {
            $routes->post('(:num)/check', 'AttendanceController::check/$1');
        }
    });
}
$routes->group('admin/users', ['filter' => 'account:admin'], static function (RouteCollection $routes): void {
    $routes->get('', 'AccountsController::users');
    $routes->get('create', 'AccountsController::user');
    $routes->post('', 'AccountsController::create');
    $routes->get('(:num)', 'AccountsController::user/$1');
    $routes->get('(:num)/edit', 'AccountsController::edit/$1');
    $routes->post('(:num)/update', 'AccountsController::update/$1');
    $routes->post('(:num)/status', 'AccountsController::status/$1');
    $routes->post('(:num)/reset-password', 'AccountsController::reset/$1');
});
$routes->group('admin/event-categories', ['filter' => 'account:admin'], static function (RouteCollection $routes): void {
    $routes->get('', 'EventManagementController::categoryIndex');
    $routes->get('(:num)/edit', 'EventManagementController::categoryIndex/$1');
    $routes->post('', 'EventManagementController::saveCategory');
    $routes->post('(:num)', 'EventManagementController::saveCategory/$1');
    $routes->post('(:num)/delete', 'EventManagementController::saveCategory/$1/delete');
});
foreach (['admin', 'organizer', 'officer'] as $role) {
    $routes->group("$role/events", ['filter' => "account:$role"], static function (RouteCollection $routes) use ($role): void {
        $routes->get('', 'EventManagementController::index');
        $routes->get('(:num)', 'EventManagementController::show/$1');
        if ($role === 'officer') {
            return;
        }
        $routes->get('create', 'EventManagementController::createForm');
        $routes->get('(:num)/edit', 'EventManagementController::edit/$1');
        $routes->post('', 'EventManagementController::create');
        $routes->post('(:num)/update', 'EventManagementController::update/$1');
        foreach (['publish', 'archive', 'delete'] as $action) {
            $routes->post("(:num)/$action", 'EventManagementController::transition/$1/' . $action);
        }
        $routes->get('(:num)/tickets', 'EventManagementController::tickets/$1');
        $routes->get('(:num)/tickets/(:num)/edit', 'EventManagementController::tickets/$1/$2');
        $routes->post('(:num)/tickets', 'EventManagementController::saveTicket/$1');
        $routes->post('(:num)/tickets/(:num)/update', 'EventManagementController::saveTicket/$1/$2');
        foreach (['delete', 'active', 'inactive'] as $action) {
            $routes->post("(:num)/tickets/(:num)/$action", 'EventManagementController::changeTicket/$1/$2/' . $action);
        }
        $routes->get('(:num)/assignments', 'EventManagementController::assignments/$1');
        $routes->post('(:num)/assignments', 'EventManagementController::assign/$1');
        $routes->post('(:num)/assignments/(:num)/remove', 'EventManagementController::unassign/$1/$2');
    });
}
