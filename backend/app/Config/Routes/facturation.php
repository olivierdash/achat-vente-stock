<?php

/** @var CodeIgniter\Router\RouteCollection $routes */

$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->group('', ['filter' => 'role:ACHAT,FINANCE,DG'], static function ($routes) {
        $routes->get('factures', 'Facturation\FactureController::index');
        $routes->get('factures/(:num)', 'Facturation\FactureController::voir/$1');
    });

    $routes->group('', ['filter' => 'role:ACHAT'], static function ($routes) {
        $routes->post('factures', 'Facturation\FactureController::creer');
        $routes->post('factures/(:num)/annuler', 'Facturation\FactureController::annuler/$1');
    });

    $routes->group('', ['filter' => 'role:FINANCE'], static function ($routes) {
        $routes->post('factures/(:num)/paiements', 'Facturation\PaiementController::creer/$1');
        $routes->get('factures/(:num)/paiements', 'Facturation\PaiementController::index/$1');
    });

    $routes->group('', ['filter' => 'role:ACHAT,FINANCE,DG'], static function ($routes) {
        $routes->get('bons-reception', 'Facturation\FactureController::lignesFacturables');
    });

    $routes->get('notifications', 'Facturation\NotificationController::index');
    $routes->get('notifications/non-lues/nombre', 'Facturation\NotificationController::nombreNonLues');
    $routes->post('notifications/(:num)/lue', 'Facturation\NotificationController::marquerLue/$1');
    $routes->post('notifications/tout-lire', 'Facturation\NotificationController::toutLire');

    $routes->group('', ['filter' => 'role:DG'], static function ($routes) {
        $routes->get('audit', 'Facturation\AuditController::index');
    });
});
