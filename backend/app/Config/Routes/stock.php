<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('stock', 'Stock\StockController::index', ['filter' => 'auth']);
$routes->get('stock/(:num)', 'Stock\StockController::voir/$1', ['filter' => 'auth']);
$routes->get('mouvements-stock', 'Stock\StockController::mouvements', ['filter' => 'auth']);
