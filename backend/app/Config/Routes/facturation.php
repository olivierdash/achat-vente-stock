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

$routes->group('factures/(:num)', function($routes) {
    // POST /api/v1/factures/{id}/paiements : Enregistrer un versement
    $routes->post('paiements', 'PaiementController::creer', ['filter' => 'role:FINANCE']);
    
    // GET /api/v1/factures/{id}/paiements : Liste des versements d'une facture
    $routes->get('paiements', 'PaiementController::index', ['filter' => 'role:FINANCE']);
});

$routes->get('notifications', 'NotificationController::index');
$routes->get('notifications/non-lues/nombre', 'NotificationController::nombreNonLues');
$routes->post('notifications/(:num)/lue', 'NotificationController::marquerLue/$1');
$routes->post('notifications/tout-lire', 'NotificationController::toutLire');

// Route d'audit (Sécurisée au niveau filtre par le rôle DG)
$routes->get('audit', 'AuditController::index', ['filter' => 'role:DG']);
