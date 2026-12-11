<?php

/** @var CodeIgniter\Router\RouteCollection $routes */

// Routes du module commande
// (ce fichier est déjà inclus dans le groupe api/v1 par Config/Routes.php, comme socle.php)

// --- Bons de commande : lecture pour les rôles qui les consultent ---
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->group('', ['filter' => 'role:ACHAT,DG,FINANCE,MAGASINIER'], static function ($routes) {
        $routes->get('bons-commande',           'Commande\BonCommandeController::index');
        $routes->get('bons-commande/(:num)',    'Commande\BonCommandeController::voir/$1');
    });
});

// --- Bons de commande : création réservée au rôle ACHAT ---
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->group('', ['filter' => 'role:ACHAT'], static function ($routes) {
        $routes->post('bons-commande', 'Commande\BonCommandeController::creer');
    });
});