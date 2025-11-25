<?php

declare(strict_types=1);

use Bitrix\Main\Config\Option;
use Bitrix\Main\Web\HttpClient;
use Bitrix\Main\DI\ServiceLocator;
use Ispitsyn\Products\Services\ProductService;
use Ispitsyn\Products\Services\RateLimiter;
use Ispitsyn\Products\Services\SyncService;

return [
    'controllers' => [
        'value' => [
            'defaultNamespace' => '\\Ispitsyn\\Products\\Http\\Controllers\\',
            'restIntegration' => [
                'enabled' => true,
            ],
        ],
        'readonly' => true,
    ],
    'services' => [
        'value' => [
            'ispitsyn.products.productService' => [
                'className' => ProductService::class,
            ],

            'ispitsyn.products.rateLimiter' => [
                'className' => RateLimiter::class,
            ],

            'ispitsyn.products.externalApiToken' => [
                'constructor' => static function () {
                    return Option::get(
                        'ispitsyn.products',
                        'external_api_token'
                    );
                },
            ],

            'ispitsyn.products.httpClient' => [
                'constructor' => static function () {
                    return new HttpClient([
                        'socketTimeout' => 30,
                        'streamTimeout' => 60,
                        'waitResponse' => true,
                    ]);
                },
            ],

            'ispitsyn.products.syncService' => [
                'constructor' => static function () {
                    $locator = ServiceLocator::getInstance();

                    $httpClient = new HttpClient([
                        'socketTimeout' => 30,
                        'streamTimeout' => 60,
                        'waitResponse' => true,
                    ]);

                    $token = $locator->get('ispitsyn.products.externalApiToken');
                    if (!empty($token)) {
                        $httpClient->setHeader('Authorization', 'Bearer ' . $token);
                    }

                    return new SyncService(
                        $locator->get('ispitsyn.products.productService'),
                        $httpClient
                    );
                },
            ],
        ],
        'readonly' => true,
    ]
];
