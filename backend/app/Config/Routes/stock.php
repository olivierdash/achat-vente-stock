<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('reservations', 'Stock\ReservationController::index', ['filter' => 'auth']);
$routes->post('reservations', 'Stock\ReservationController::creer', ['filter' => 'auth']);
$routes->post('reservations/(:num)/liberer', 'Stock\ReservationController::liberer/$1', ['filter' => 'auth']);
$routes->post('reservations/(:num)/consommer', 'Stock\ReservationController::consommer/$1', ['filter' => 'auth']);
