<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

$routes->group('api/v1', ['namespace' => 'App\Controllers\Api\V1'], static function ($routes) {
    $routes->get('ping', static fn () => service('response')->setJSON(['ok' => true, 'data' => 'pong']));

    foreach (['socle', 'demande', 'commande', 'stock', 'facturation'] as $module) {
        require APPPATH . 'Config/Routes/' . $module . '.php';
    }
});
