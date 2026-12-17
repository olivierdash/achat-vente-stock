<?php

/** @var CodeIgniter\Router\RouteCollection $routes */

// Routes du module socle

// --- Auth (publiques / auth simple) ---
$routes->post('auth/connexion', 'Socle\AuthController::connexion');
$routes->get ('auth/moi',       'Socle\AuthController::moi', ['filter' => 'auth']);

// --- Catalogue : lecture pour tous les connectés ---
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('categories',   'Socle\CategorieController::index');
    $routes->get('produits',     'Socle\ProduitController::index');
    $routes->get('fournisseurs', 'Socle\FournisseurController::index');
});

// --- Catalogue : écriture réservée au rôle ACHAT ---
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->group('', ['filter' => 'role:ACHAT'], static function ($routes) {
        $routes->post('categories', 'Socle\CategorieController::creer');
        $routes->put ('categories/(:num)', 'Socle\CategorieController::modifier/$1');
        $routes->put ('categories/(:num)/departements', 'Socle\CategorieController::definirDepartements/$1');

        $routes->post('produits', 'Socle\ProduitController::creer');
        $routes->put ('produits/(:num)', 'Socle\ProduitController::modifier/$1');
        $routes->post('produits/(:num)/desactiver', 'Socle\ProduitController::desactiver/$1');

        $routes->post('fournisseurs', 'Socle\FournisseurController::creer');
        $routes->put ('fournisseurs/(:num)', 'Socle\FournisseurController::modifier/$1');
        $routes->post('fournisseurs/(:num)/desactiver', 'Socle\FournisseurController::desactiver/$1');
    });
});

// --- Administration : réservé au rôle DG ---
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->group('', ['filter' => 'role:DG'], static function ($routes) {
        $routes->get ('departements',                  'Socle\DepartementController::index');
        $routes->post('departements',                  'Socle\DepartementController::creer');
        $routes->put ('departements/(:num)',           'Socle\DepartementController::modifier/$1');
        $routes->put ('departements/(:num)/manager',   'Socle\DepartementController::changerManager/$1');

        $routes->get ('utilisateurs',                  'Socle\UtilisateurController::index');
        $routes->post('utilisateurs',                  'Socle\UtilisateurController::creer');
        $routes->put ('utilisateurs/(:num)',           'Socle\UtilisateurController::modifier/$1');
        $routes->post('utilisateurs/(:num)/desactiver','Socle\UtilisateurController::desactiver/$1');

        $routes->get ('parametres',                    'Socle\ParametreController::index');
        $routes->put ('parametres/(:segment)',         'Socle\ParametreController::modifier/$1');
    });
});
