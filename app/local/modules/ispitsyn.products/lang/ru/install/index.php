<?php

declare(strict_types=1);

$MESS['ISPITSYN_PRODUCTS_MODULE_NAME'] = 'ISpitsyn: Товары';
$MESS['ISPITSYN_PRODUCTS_MODULE_DESCRIPTION'] = 'Модуль для синхронизации товаров между сайтом и внешними системами через API';
$MESS['ISPITSYN_PRODUCTS_PARTNER_NAME'] = 'ISpitsyn';
$MESS['ISPITSYN_PRODUCTS_PARTNER_URI'] = 'https://t.me/Ispitsyn';

$MESS['ISPITSYN_PRODUCTS_INSTALL_TITLE'] = 'Установка модуля "ISpitsyn: Товары"';
$MESS['ISPITSYN_PRODUCTS_UNINSTALL_TITLE'] = 'Удаление модуля "ISpitsyn: Товары"';

$MESS['ISPITSYN_PRODUCTS_INSTALL_SUCCESS'] = 'Модуль "ISpitsyn: Товары" успешно установлен!';
$MESS['ISPITSYN_PRODUCTS_INSTALL_NOTES'] = 'Следующие шаги:';
$MESS['ISPITSYN_PRODUCTS_INSTALL_NOTE_1'] = 'Выполните миграцию через Sprint.Migration для создания инфоблока "products" (миграция: add_iblock_products20251124182752)';
$MESS['ISPITSYN_PRODUCTS_INSTALL_NOTE_2'] = 'Настройте OAuth 2.0 или создайте входящий вебхук в разделе "Приложения > Вебхуки"';
$MESS['ISPITSYN_PRODUCTS_INSTALL_NOTE_3'] = 'Изучите документацию в файле README.md в папке модуля';
$MESS['ISPITSYN_PRODUCTS_INSTALL_BACK'] = 'Вернуться к списку модулей';

$MESS['ISPITSYN_PRODUCTS_UNINSTALL_SUCCESS'] = 'Модуль "ISpitsyn: Товары" успешно удален!';
$MESS['ISPITSYN_PRODUCTS_UNINSTALL_WARNING'] = 'Внимание: обработчики событий и таблица b_rest_sync_log удалены. Файлы логов остаются в директории /logs.';
$MESS['ISPITSYN_PRODUCTS_UNINSTALL_BACK'] = 'Вернуться к списку модулей';