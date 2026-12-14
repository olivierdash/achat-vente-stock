<?php

/** @var CodeIgniter\Router\RouteCollection $routes */

// Routes du module commande
// (ce fichier est déjà inclus dans le groupe api/v1 par Config/Routes.php, comme socle.php)

// --- Lecture : bons de commande, livraison, réception, retour ---
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->group('', ['filter' => 'role:ACHAT,DG,FINANCE,MAGASINIER'], static function ($routes) {
        $routes->get('bons-commande',          'Commande\BonCommandeController::index');
        $routes->get('bons-commande/(:num)',   'Commande\BonCommandeController::voir/$1');

        $routes->get('bons-livraison',         'Commande\BonLivraisonController::index');
        $routes->get('bons-livraison/(:num)',  'Commande\BonLivraisonController::voir/$1');

        $routes->get('bons-reception/(:num)',  'Commande\BonReceptionController::voir/$1');

        $routes->get('bons-retour',            'Commande\BonRetourController::index');
        $routes->get('bons-retour/(:num)',     'Commande\BonRetourController::voir/$1');
    });
});

// --- Reliquats : service achat (lecture aussi pour la DG) ---
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->group('', ['filter' => 'role:ACHAT,DG'], static function ($routes) {
        $routes->get('reliquats', 'Commande\ReliquatController::index');
    });
    $routes->group('', ['filter' => 'role:ACHAT'], static function ($routes) {
        $routes->post('reliquats/(:num)/decision', 'Commande\ReliquatController::decider/$1');
    });
});

// --- Création de bon de commande : ACHAT ---
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->group('', ['filter' => 'role:ACHAT'], static function ($routes) {
        $routes->post('bons-commande', 'Commande\BonCommandeController::creer');
    });
});

// --- Saisie d'un BL : ACHAT ou MAGASINIER ---
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->group('', ['filter' => 'role:ACHAT,MAGASINIER'], static function ($routes) {
        $routes->post('bons-livraison', 'Commande\BonLivraisonController::creer');
    });
});

// --- Réception : réservée au magasinier ---
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->group('', ['filter' => 'role:MAGASINIER'], static function ($routes) {
        $routes->post('bons-reception',                  'Commande\BonReceptionController::creer');
        $routes->post('bons-reception/(:num)/valider',   'Commande\BonReceptionController::valider/$1');
    });
});

// --- Retours : actions du magasinier ---
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->group('', ['filter' => 'role:MAGASINIER'], static function ($routes) {
        $routes->post('bons-retour/(:num)/accepter',             'Commande\BonRetourController::accepter/$1');
        $routes->post('bons-retour/(:num)/confirmer-enlevement', 'Commande\BonRetourController::confirmerEnlevement/$1');
        $routes->post('bons-retour/(:num)/garder',               'Commande\BonRetourController::garder/$1');
    });
});

// --- Retours : décision après délai dépassé ---
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->group('', ['filter' => 'role:ACHAT,MAGASINIER'], static function ($routes) {
        $routes->post('bons-retour/(:num)/decider', 'Commande\BonRetourController::decider/$1');
    });
});