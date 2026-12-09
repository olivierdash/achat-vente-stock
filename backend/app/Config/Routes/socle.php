<?php

/** @var CodeIgniter\Router\RouteCollection $routes */

// Routes du module socle

$routes->post('auth/connexion', 'Socle\AuthController::connexion');
$routes->get('auth/moi', 'Socle\AuthController::moi', ['filter' => 'auth']);