<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

/*
 * API JSON versionnée.
 *
 * Chaque module possède son propre fichier dans Config/Routes/. On inclut
 * automatiquement ceux qui existent pour éviter de bloquer les modules dont
 * la branche n'est pas encore fusionnée.
 */
$routes->group('api/v1', ['namespace' => 'App\Controllers\Api\V1'], static function (RouteCollection $routes): void {
    $routes->get('ping', 'PingController::index');

    foreach (['socle', 'demande', 'commande', 'stock', 'facturation'] as $module) {
        $fichier = APPPATH . 'Config/Routes/' . $module . '.php';

        if (is_file($fichier)) {
            require $fichier;
        }
    }
});
