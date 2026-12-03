<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->setAutoRoute(false);
$routes->get('/', 'PublicSite\HomeController::index');
$routes->get('events', 'PublicSite\HomeController::index');
$routes->get('events/([a-z0-9-]+)', 'PublicSite\HomeController::detail/$1');
