<?php

/** @var CodeIgniter\Router\RouteCollection $routes */

// Routes du module commande
$routes->group('api/v1', ['filter' => 'auth'], static function ($routes): void {
    $routes->get('bons-commande', 'Api\\V1\\Commande\\BonCommandeController::index', ['filter' => 'role:ACHAT']);
    $routes->post('bons-commande', 'Api\\V1\\Commande\\BonCommandeController::creer', ['filter' => 'role:ACHAT']);
    $routes->get('bons-commande/(:num)', 'Api\\V1\\Commande\\BonCommandeController::voir/$1', ['filter' => 'role:ACHAT']);
});
