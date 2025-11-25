<?php

declare(strict_types=1);

defined('B_PROLOG_INCLUDED') and (B_PROLOG_INCLUDED === true) or die();

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\EventManager;
use Bitrix\Main\ModuleManager;
use Bitrix\Main\Loader;
use Bitrix\Main\Application;
use Ispitsyn\Products\Models\SyncLogTable;

Loc::loadMessages(__FILE__);

class ispitsyn_products extends CModule
{
    public $MODULE_ID = 'ispitsyn.products';
    public $MODULE_VERSION;
    public $MODULE_VERSION_DATE;
    public $MODULE_NAME;
    public $MODULE_DESCRIPTION;
    public $PARTNER_NAME;
    public $PARTNER_URI;

    public function __construct()
    {
        $arModuleVersion = [];
        include(__DIR__ . '/version.php');

        if (is_array($arModuleVersion) && array_key_exists('VERSION', $arModuleVersion)) {
            $this->MODULE_VERSION = $arModuleVersion['VERSION'];
            $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        }

        $this->MODULE_NAME = Loc::getMessage('ISPITSYN_PRODUCTS_MODULE_NAME');
        $this->MODULE_DESCRIPTION = Loc::getMessage('ISPITSYN_PRODUCTS_MODULE_DESCRIPTION');
        $this->PARTNER_NAME = Loc::getMessage('ISPITSYN_PRODUCTS_PARTNER_NAME');
        $this->PARTNER_URI = Loc::getMessage('ISPITSYN_PRODUCTS_PARTNER_URI');
    }

    public function DoInstall(): void
    {
        global $APPLICATION;

        ModuleManager::registerModule($this->MODULE_ID);

        if (\Bitrix\Main\Loader::includeModule('rest')) {
            \Bitrix\Rest\APIManager::registerModule('mymodule');
        }

        $this->InstallDB();
        $this->InstallEvents();

        $APPLICATION->IncludeAdminFile(
            Loc::getMessage('ISPITSYN_PRODUCTS_INSTALL_TITLE'),
            __DIR__ . '/step.php'
        );
    }

    public function DoUninstall(): void
    {
        global $APPLICATION;

        $this->UnInstallEvents();
        $this->UnInstallDB();

        ModuleManager::unRegisterModule($this->MODULE_ID);

        $APPLICATION->IncludeAdminFile(
            Loc::getMessage('ISPITSYN_PRODUCTS_UNINSTALL_TITLE'),
            __DIR__ . '/unstep.php'
        );
    }

    public function InstallDB(): bool
    {
        Loader::includeModule($this->MODULE_ID);

        if (Loader::includeModule('main')) {
            $ormClasses = [
                SyncLogTable::class,
            ];

            $connection = Application::getConnection();

            foreach ($ormClasses as $className) {
                try {
                    if (!$connection->isTableExists($className::getTableName())) {
                        $className::getEntity()->createDbTable();
                    }
                } catch (\Exception $e) {
                    AddMessage2Log(
                        "Error creating table for {$className}: " . $e->getMessage(),
                        'ispitsyn.products'
                    );
                }
            }
        }

        return true;
    }

    public function UnInstallDB(): bool
    {
        if (Loader::includeModule('main')) {
            $connection = Application::getConnection();

            $tables = [
                'b_rest_sync_log',
            ];

            foreach ($tables as $tableName) {
                try {
                    if ($connection->isTableExists($tableName)) {
                        $connection->dropTable($tableName);
                    }
                } catch (\Exception $e) {
                    AddMessage2Log(
                        "Error dropping table {$tableName}: " . $e->getMessage(),
                        'ispitsyn.products'
                    );
                }
            }
        }

        return true;
    }

    private function getEventHandlers(): array
    {
        $handlerClass = 'Ispitsyn\\Products\\Handlers\\ProductEventHandler';

        return [
            ['iblock', 'OnAfterIBlockElementAdd', $this->MODULE_ID, $handlerClass, 'onAfterIBlockElementAdd'],
            ['iblock', 'OnAfterIBlockElementUpdate', $this->MODULE_ID, $handlerClass, 'onAfterIBlockElementUpdate'],
            ['iblock', 'OnBeforeIBlockElementDelete', $this->MODULE_ID, $handlerClass, 'onAfterIBlockElementDelete'],
        ];
    }

    public function InstallEvents(): void
    {
        $eventManager = EventManager::getInstance();

        foreach ($this->getEventHandlers() as $event) {
            $eventManager->registerEventHandler(...$event);
        }
    }

    public function UnInstallEvents(): void
    {
        $eventManager = EventManager::getInstance();

        foreach ($this->getEventHandlers() as $event) {
            $eventManager->unRegisterEventHandler(...$event);
        }
    }
}
