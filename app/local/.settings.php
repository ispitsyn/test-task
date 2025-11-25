<?php

declare(strict_types=1);

return [
    'cache_flags' => [
        'value' => [
            'config_options' => 3600.0,
        ],
        'readonly' => false,
    ],
    'cookies' => [
        'value' => [
            'secure' => false,
            'http_only' => true,
        ],
        'readonly' => false,
    ],
    'exception_handling' => [
        'value' => [
            'debug' => true,
            'handled_errors_types' => 4437,
            'exception_errors_types' => 4437,
            'ignore_silence' => false,
            'assertion_throws_exception' => true,
            'assertion_error_type' => 256,
            'log' => null,
        ],
        'readonly' => false,
    ],
    'connections' => [
        'value' => [
            'default' => [
                'host' => getenv('DB_HOST'),
                'database' => getenv('DB_NAME'),
                'login' => getenv('DB_USER'),
                'password' =>getenv('DB_PASSWORD'),
                'options' => 2.0,
                'className' => '\\Bitrix\\Main\\DB\\MysqliConnection',
            ],
        ],
        'readonly' => true,
    ],
    'crypto' => [
        'value' => [
            'crypto_key' => getenv('CRYPTO_KEY'),
        ],
        'readonly' => true,
    ],
    'messenger' => [
        'value' => [
            'run_mode' => null,
            'brokers' => [
                'default' => [
                    'type' => 'db',
                    'params' => [
                        'table' => 'Bitrix\\Main\\Messenger\\Internals\\Storage\\Db\\Model\\MessengerMessageTable',
                    ],
                ],
            ],
            'queues' => [],
        ],
        'readonly' => true,
    ],
    'composer' => [
        'value' => [
            'config_path' => 'composer.json',
        ],
    ],
    'routing' => [
        'value' => [
            'config' => ['web.php', 'api.php']
        ]
    ],
];
