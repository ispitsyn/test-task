<?php

declare(strict_types=1);

defined('B_PROLOG_INCLUDED') and (B_PROLOG_INCLUDED === true) or die();

use Bitrix\Main\Loader;

if (!Loader::includeModule('ispitsyn.products')) {
    return;
}
