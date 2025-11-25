<?php

declare(strict_types=1);

namespace Ispitsyn\Products\Orm\Product;

use Bitrix\Iblock\Elements\ElementProductsTable;

/**
 * ORM таблица для работы с товарами инфоблока
 */
class ProductTable extends ElementProductsTable
{
    public static function getObjectClass(): string
    {
        return Product::class;
    }

    public static function getCollectionClass(): string
    {
        return ProductCollection::class;
    }

    public static function getIBlockId(): int
    {
        $entity = static::getEntity();
        return $entity->getIBlock()->getId();
    }
}
