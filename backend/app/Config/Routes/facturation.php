<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->group('api/v1', ['namespace' => 'App\Controllers\Api\V1\Facturation'], function ($routes) {
    
    // GET /api/v1/factures : Liste des factures (filtrable)
    $routes->get('factures', 'FactureController::index');
    
    // POST /api/v1/factures : Créer/saisir une nouvelle facture
    $routes->post('factures', 'FactureController::creer');
    
    // GET /api/v1/factures/{id} : Voir les détails d'une facture spécifique
    $routes->get('factures/(:num)', 'FactureController::voir/$1');
    
    // POST /api/v1/factures/{id}/annuler : Annuler une facture
    $routes->post('factures/(:num)/annuler', 'FactureController::annuler/$1');
    
});
