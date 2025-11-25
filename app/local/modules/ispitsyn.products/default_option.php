<?php

/**
 * Значения по умолчанию для настроек модуля ispitsyn.products
 *
 * Значения загружаются из переменных окружения при первой инициализации модуля
 * Приоритет: Option::get() (значения из БД) > default_option.php (env-переменные)
 */

declare(strict_types=1);

$ispitsyn_products_default_option = [
    'external_api_token' => getenv('PRODUCTS_EXTERNAL_API_TOKEN') ?: '',
];
