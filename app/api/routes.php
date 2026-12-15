<?php

use app\api\ApiAuthMiddleware;
use app\api\DeprecationMiddleware;
use app\api\v1\OrderControllerV1;
use app\api\v2\OrderControllerV2;
use app\middlewares\SecurityHeadersMiddleware;
use flight\net\Router;

/** @var Router $router */

$router->group('/api/v1', function (Router $router) {
    $router->get('/orders', [OrderControllerV1::class, 'lister']);
    $router->get('/orders/@id:[0-9]+', [OrderControllerV1::class, 'lire']);
    $router->post('/orders', [OrderControllerV1::class, 'creer']);
    $router->put('/orders/@id:[0-9]+', [OrderControllerV1::class, 'modifier']);
    $router->delete('/orders/@id:[0-9]+', [OrderControllerV1::class, 'supprimer']);
}, [SecurityHeadersMiddleware::class, DeprecationMiddleware::class, ApiAuthMiddleware::class]);


$router->group('/api/v2', function (Router $router) {
    $router->get('/orders', [OrderControllerV2::class, 'lister']);
    $router->get('/orders/@id:[0-9]+', [OrderControllerV2::class, 'lire']);
    $router->post('/orders', [OrderControllerV2::class, 'creer']);
    $router->put('/orders/@id:[0-9]+', [OrderControllerV2::class, 'modifier']);
    $router->delete('/orders/@id:[0-9]+', [OrderControllerV2::class, 'supprimer']);
}, [SecurityHeadersMiddleware::class, ApiAuthMiddleware::class]);
