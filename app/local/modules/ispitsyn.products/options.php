<?php

declare(strict_types=1);

defined('B_PROLOG_INCLUDED') and (B_PROLOG_INCLUDED === true) or die();

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Config\Option;
use Bitrix\Main\HttpApplication;

$module_id = 'ispitsyn.products';

Loc::loadMessages(__FILE__);

$request = HttpApplication::getInstance()->getContext()->getRequest();

$tabControl = new CAdminTabControl('tabControl', [
    [
        'DIV' => 'edit1',
        'TAB' => Loc::getMessage('ISPITSYN_PRODUCTS_OPTIONS_TAB_SETTINGS'),
        'TITLE' => Loc::getMessage('ISPITSYN_PRODUCTS_OPTIONS_TAB_SETTINGS_TITLE'),
    ],
]);

if ($request->isPost() && $request->getPost('save') && check_bitrix_sessid()) {
    Option::set(
        $module_id,
        'external_api_token',
        (string)$request->getPost('external_api_token')
    );

    CAdminMessage::ShowNote(Loc::getMessage('ISPITSYN_PRODUCTS_OPTIONS_SAVED'));
}

$externalApiToken = Option::get($module_id, 'external_api_token');

?>

<form method="post" action="<?= $APPLICATION->GetCurPage() ?>?mid=<?= htmlspecialcharsbx($module_id) ?>&lang=<?= LANGUAGE_ID ?>">
    <?= bitrix_sessid_post() ?>
    <?php $tabControl->Begin(); ?>
    <?php $tabControl->BeginNextTab(); ?>

    <tr>
        <td width="40%" class="adm-detail-content-cell-l">
            <label for="external_api_token">
                <?= Loc::getMessage('ISPITSYN_PRODUCTS_OPTIONS_EXTERNAL_API_TOKEN') ?>:
            </label>
        </td>
        <td width="60%" class="adm-detail-content-cell-r">
            <input
                type="text"
                id="external_api_token"
                name="external_api_token"
                value="<?= htmlspecialcharsbx($externalApiToken) ?>"
                size="50"
                placeholder="<?= Loc::getMessage('ISPITSYN_PRODUCTS_OPTIONS_EXTERNAL_API_TOKEN_PLACEHOLDER') ?>"
            />
            <br>
            <small><?= Loc::getMessage('ISPITSYN_PRODUCTS_OPTIONS_EXTERNAL_API_TOKEN_HINT') ?></small>
        </td>
    </tr>

    <?php $tabControl->Buttons(); ?>

    <input
        type="submit"
        name="save"
        value="<?= Loc::getMessage('ISPITSYN_PRODUCTS_OPTIONS_SAVE') ?>"
        class="adm-btn-save"
    />
    <input
        type="reset"
        name="reset"
        value="<?= Loc::getMessage('ISPITSYN_PRODUCTS_OPTIONS_RESET') ?>"
    />

    <?php $tabControl->End(); ?>
</form>
