<?php

/** @var CodeIgniter\Router\RouteCollection $routes */

// Routes du module socle

// --- Auth (publiques / auth simple) ---
$routes->post('auth/connexion', 'Socle\AuthController::connexion');
$routes->get ('auth/moi',       'Socle\AuthController::moi', ['filter' => 'auth']);

// --- Administration : réservé au rôle DG ---
// auth d'abord (401 si pas connecté), puis role:DG (403 si mauvais rôle)
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->group('', ['filter' => 'role:DG'], static function ($routes) {

        // Départements
        $routes->get ('departements',                  'Socle\DepartementController::index');
        $routes->post('departements',                  'Socle\DepartementController::creer');
        $routes->put ('departements/(:num)',           'Socle\DepartementController::modifier/$1');
        $routes->put ('departements/(:num)/manager',   'Socle\DepartementController::changerManager/$1');

        // Utilisateurs
        $routes->get ('utilisateurs',                  'Socle\UtilisateurController::index');
        $routes->post('utilisateurs',                  'Socle\UtilisateurController::creer');
        $routes->put ('utilisateurs/(:num)',           'Socle\UtilisateurController::modifier/$1');
        $routes->post('utilisateurs/(:num)/desactiver','Socle\UtilisateurController::desactiver/$1');

        // Paramètres
        $routes->get ('parametres',                    'Socle\ParametreController::index');
        $routes->put ('parametres/(:segment)',         'Socle\ParametreController::modifier/$1');
    });
});