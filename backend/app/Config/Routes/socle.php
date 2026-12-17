<?php

/**
 * Routes du module Socle.
 *
 * Ce fichier est inclus dans le groupe /api/v1 par Config/Routes.php.
 *
 * @var CodeIgniter\Router\RouteCollection $routes
 */
$routes->get('produits', 'Socle\ProduitController::index');
$routes->get('utilisateurs', 'Socle\UtilisateurController::index');
