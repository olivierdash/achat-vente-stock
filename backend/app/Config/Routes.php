<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

require_once APPPATH . 'Config/Routes/facturation.php';
