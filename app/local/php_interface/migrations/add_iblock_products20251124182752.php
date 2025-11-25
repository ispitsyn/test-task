<?php

namespace Sprint\Migration;


class add_iblock_products20251124182752 extends Version
{
    protected $author = "admin";

    protected $description = "Создание инфоблока продуктов";

    protected $moduleVersion = "5.5.3";

    /**
     * Создание инфоблока для товаров
     *
     * @return bool|void
     * @throws \Sprint\Migration\Exceptions\HelperException
     */
    public function up()
    {
        $helper = $this->getHelperManager();

        $helper->Iblock()->saveIblockType([
            'ID' => 'catalog',
            'SECTIONS' => 'Y',
            'IN_RSS' => 'N',
            'SORT' => 100,
            'LANG' => [
                'ru' => [
                    'NAME' => 'Каталог',
                    'SECTION_NAME' => 'Разделы',
                    'ELEMENT_NAME' => 'Товары',
                ],
                'en' => [
                    'NAME' => 'Catalog',
                    'SECTION_NAME' => 'Sections',
                    'ELEMENT_NAME' => 'Products',
                ],
            ],
        ]);

        $iblockId = $helper->Iblock()->saveIblock([
            'NAME' => 'Товары',
            'CODE' => 'products',
            'API_CODE' => 'Products',
            'IBLOCK_TYPE_ID' => 'catalog',
            'LID' => ['s1'],
            'LIST_PAGE_URL' => '#SITE_DIR#/catalog/',
            'DETAIL_PAGE_URL' => '#SITE_DIR#/catalog/#ELEMENT_CODE#/',
            'SECTION_PAGE_URL' => '#SITE_DIR#/catalog/#SECTION_CODE#/',
            'INDEX_ELEMENT' => 'Y',
            'INDEX_SECTION' => 'Y',
        ]);

        $helper->Iblock()->saveIblockFields($iblockId, [
            'CODE' => [
                'IS_REQUIRED' => 'N',
                'DEFAULT_VALUE' => [
                    'TRANSLITERATION' => 'Y',
                    'UNIQUE' => 'Y',
                ],
            ],
            'ACTIVE' => [
                'IS_REQUIRED' => 'Y',
                'DEFAULT_VALUE' => 'Y',
            ],
        ]);

        $helper->Iblock()->saveProperty($iblockId, [
            'NAME' => 'Цена',
            'CODE' => 'PRICE',
            'PROPERTY_TYPE' => 'N',
            'USER_TYPE' => null,
            'MULTIPLE' => 'N',
            'IS_REQUIRED' => 'Y',
            'FILTRABLE' => 'Y',
            'ACTIVE' => 'Y',
            'SORT' => 100,
        ]);

        $helper->Iblock()->saveProperty($iblockId, [
            'NAME' => 'Артикул',
            'CODE' => 'ARTICLE',
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => null,
            'MULTIPLE' => 'N',
            'IS_REQUIRED' => 'Y',
            'FILTRABLE' => 'Y',
            'ACTIVE' => 'Y',
            'SORT' => 200,
        ]);

        $this->outSuccess('Инфоблок "Товары" (CODE: products) успешно создан с ID: ' . $iblockId);
        $this->outSuccess('Свойства PRICE и ARTICLE добавлены');
    }

    /**
     * Откат миграции - удаление инфоблока и типа
     *
     * @return bool|void
     * @throws \Sprint\Migration\Exceptions\HelperException
     */
    public function down()
    {
        $helper = $this->getHelperManager();

        $ok = $helper->Iblock()->deleteIblockIfExists('products');

        if ($ok) {
            $this->outSuccess('Инфоблок "Товары" (CODE: products) успешно удален');
        } else {
            $this->outError('Ошибка удаления инфоблока');
        }

        $typeHelper = $helper->Iblock();

        $iblocks = \CIBlock::GetList([], ['TYPE' => 'catalog']);
        if ($iblocks->SelectedRowsCount() === 0) {
            $okType = $typeHelper->deleteIblockTypeIfExists('catalog');
            if ($okType) {
                $this->outSuccess('Тип инфоблока "catalog" успешно удален');
            }
        } else {
            $this->outWarning('Тип инфоблока "catalog" не удален, т.к. используется другими инфоблоками');
        }
    }
}
