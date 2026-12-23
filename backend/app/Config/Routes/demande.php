<?php

/**
 * Routes du module Demande.
 *
 * Ce fichier est inclus dans le groupe /api/v1 par Config/Routes.php.
 *
 * @var CodeIgniter\Router\RouteCollection $routes
 */
$routes->get('demandes-achat', 'Demande\DemandeAchatController::index');
$routes->post('demandes-achat', 'Demande\DemandeAchatController::creer');
$routes->get('demandes-achat/(:num)', 'Demande\DemandeAchatController::show/$1');
$routes->post('demandes-achat/(:num)/soumettre', 'Demande\DemandeAchatController::soumettre/$1');
$routes->get('demandes-achat/(:num)/proformas', 'Demande\ProformaController::index/$1');
$routes->post('demandes-achat/(:num)/proformas', 'Demande\ProformaController::creer/$1');
$routes->get('demandes-achat/(:num)/comparaison', 'Demande\DemandeAchatController::comparaison/$1');
$routes->post('demandes-achat/(:num)/choix', 'Demande\DemandeAchatController::choisir/$1');
$routes->post('demandes-achat/(:num)/lancer-validation', 'Demande\DemandeAchatController::lancerValidation/$1');
$routes->post('demandes-achat/(:num)/valider', 'Demande\ValidationController::valider/$1');
$routes->post('demandes-achat/(:num)/rejeter', 'Demande\ValidationController::rejeter/$1');

$routes->get('validations/a-traiter', 'Demande\ValidationController::aTraiter');
$routes->post('validations/(:num)/decision', 'Demande\ValidationController::decider/$1');
