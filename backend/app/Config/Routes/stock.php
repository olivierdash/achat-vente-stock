<?php

/** @var CodeIgniter\Router\RouteCollection $routes */

// Routes du module stock
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->group('', ['filter' => 'role:ACHAT,DG,MAGASINIER'], static function ($routes) {
        $routes->get('stock', 'Stock\StockController::index');
        $routes->get('stock/(:num)', 'Stock\StockController::voir/$1');
        $routes->get('mouvements-stock', 'Stock\StockController::mouvements');
    });

    $routes->get('quarantaine', 'Stock\QuarantaineController::index');
    $routes->post('quarantaine/(:num)/sortir', 'Stock\QuarantaineController::sortir/$1');

    $routes->get('reclamations', 'Stock\ReclamationController::index');
    $routes->post('reclamations', 'Stock\ReclamationController::creer');
    $routes->patch('reclamations/(:num)', 'Stock\ReclamationController::changerStatut/$1');
});
