<?php

defined('B_PROLOG_INCLUDED') and (B_PROLOG_INCLUDED === true) or die();

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

if (!check_bitrix_sessid()) {
    return;
}
?>

<form action="<?= $APPLICATION->GetCurPage() ?>">
    <?= bitrix_sessid_post() ?>
    <input type="hidden" name="lang" value="<?= LANGUAGE_ID ?>">
    <input type="hidden" name="id" value="ispitsyn.products">
    <input type="hidden" name="install" value="Y">
    <input type="hidden" name="step" value="2">

    <p><?= Loc::getMessage('ISPITSYN_PRODUCTS_INSTALL_SUCCESS') ?></p>

    <p><strong><?= Loc::getMessage('ISPITSYN_PRODUCTS_INSTALL_NOTES') ?></strong></p>
    <ol>
        <li><?= Loc::getMessage('ISPITSYN_PRODUCTS_INSTALL_NOTE_1') ?></li>
        <li><?= Loc::getMessage('ISPITSYN_PRODUCTS_INSTALL_NOTE_2') ?></li>
        <li><?= Loc::getMessage('ISPITSYN_PRODUCTS_INSTALL_NOTE_3') ?></li>
    </ol>

    <input type="submit" name="inst" value="<?= Loc::getMessage('ISPITSYN_PRODUCTS_INSTALL_BACK') ?>">
</form>
