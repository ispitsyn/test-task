<?php

declare(strict_types=1);

use Bitrix\Main\Routing\RoutingConfigurator;
use Ispitsyn\Products\Http\Controllers\ProductController;

if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/vendor/autoload.php')) {
    require_once($_SERVER['DOCUMENT_ROOT'] . '/vendor/autoload.php');
}

return static function (RoutingConfigurator $router) {
    $router
        ->prefix('api')
        ->group(static function (RoutingConfigurator $router) {
            $router->get('products', [ProductController::class, 'listAction']);

            $router->post('products', [ProductController::class, 'addAction']);

            $router->patch('products', [ProductController::class, 'updateAction']);

            $router->patch('products/{id}', [ProductController::class, 'updateAction'])
                ->where('id', '[0-9]+');
        });
};