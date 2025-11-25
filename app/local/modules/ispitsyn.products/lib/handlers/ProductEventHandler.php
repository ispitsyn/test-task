<?php

declare(strict_types=1);

namespace Ispitsyn\Products\Handlers;

use Bitrix\Main\DI\ServiceLocator;
use CIBlock;

/**
 * Обработчик событий инфоблока для товаров
 */
class ProductEventHandler
{
    private const IBLOCK_CODE = 'products';
    private const LOG_FILE = '/logs/rest_products.log';

    private static ?int $iblockId = null;

    public static function onAfterIBlockElementAdd(array $fields): void
    {
        $iblockId = self::getIblockId();
        if (!$iblockId) {
            return;
        }

        if (!isset($fields['IBLOCK_ID']) || (int)$fields['IBLOCK_ID'] !== $iblockId) {
            return;
        }

        if (!isset($fields['ID']) || empty($fields['ID'])) {
            return;
        }

        global $USER;
        $userId = 0;
        $userName = 'System';

        if (isset($USER) && is_object($USER) && $USER->IsAuthorized()) {
            $userId = $USER->GetID();
            $userName = $USER->GetFullName() ?: $USER->GetLogin();
        }

        $logEntry = sprintf(
            "[%s] Product created: ID=%d, User=%s (ID=%d)\n",
            date('Y-m-d H:i:s'),
            $fields['ID'],
            $userName,
            $userId
        );

        self::writeLog($logEntry);
    }

    private static function getIblockId(): ?int
    {
        if (self::$iblockId !== null) {
            return self::$iblockId;
        }

        $iblock = CIBlock::GetList(
            [],
            ['CODE' => self::IBLOCK_CODE, 'CHECK_PERMISSIONS' => 'N']
        )->Fetch();

        if ($iblock) {
            self::$iblockId = (int)$iblock['ID'];
            return self::$iblockId;
        }

        return null;
    }

    private static function writeLog(string $message): void
    {
        $documentRoot = $_SERVER['DOCUMENT_ROOT'];
        $logFilePath = $documentRoot . self::LOG_FILE;

        $logDir = dirname($logFilePath);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        file_put_contents($logFilePath, $message, FILE_APPEND | LOCK_EX);
    }

    public static function onAfterIBlockElementUpdate(array $fields): void
    {
        $iblockId = self::getIblockId();
        if (!$iblockId) {
            return;
        }

        if (!isset($fields['IBLOCK_ID']) || (int)$fields['IBLOCK_ID'] !== $iblockId) {
            return;
        }

        $locator = ServiceLocator::getInstance();
        $productService = $locator->get('ispitsyn.products.productService');
        $productService->clearCache();
    }

    public static function onAfterIBlockElementDelete(array $fields): void
    {
        $iblockId = self::getIblockId();
        if (!$iblockId) {
            return;
        }

        if (!isset($fields['IBLOCK_ID']) || (int)$fields['IBLOCK_ID'] !== $iblockId) {
            return;
        }

        $locator = ServiceLocator::getInstance();
        $productService = $locator->get('ispitsyn.products.productService');
        $productService->clearCache();
    }

    public static function getLastLogEntries(int $lines = 100): array
    {
        $documentRoot = $_SERVER['DOCUMENT_ROOT'];
        $logFilePath = $documentRoot . self::LOG_FILE;

        if (!file_exists($logFilePath)) {
            return [];
        }

        $file = file($logFilePath);
        if ($file === false) {
            return [];
        }

        return array_slice($file, -$lines);
    }
}
