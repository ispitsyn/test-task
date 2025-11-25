<?php

declare(strict_types=1);

namespace Ispitsyn\Products\Orm\Product;

use Bitrix\Iblock\Elements\EO_Products_Collection;

/**
 * Коллекция товаров
 *
 * @method Product current()
 * @method Product[] getAll()
 */
class ProductCollection extends EO_Products_Collection
{
    /**
     * @return array<int, array{ID: int, NAME: string, PRICE: float, ARTICLE: string, ACTIVE: bool}>
     */
    public function toApiArray(): array
    {
        $result = [];
        /** @var Product $product */
        foreach ($this as $product) {
            $result[] = $product->toArray();
        }
        return $result;
    }

    /**
     * Получение списка ID товаров
     * Использует встроенный механизм коллекций Bitrix ORM
     *
     * @return int[]
     */
    public function getIdList(): array
    {
        $values = $this->collectValues();
        return array_keys($values);
    }

    /**
     * Получение карты артикулов [артикул => Product]
     * Оптимизировано для быстрого поиска по артикулу
     *
     * @return array<string, Product>
     */
    public function getArticleMap(): array
    {
        $map = [];
        /** @var Product $product */
        foreach ($this as $product) {
            $article = $product->getArticleValue();
            if ($article !== '') {
                $map[$article] = $product;
            }
        }
        return $map;
    }

    public function filterActive(): self
    {
        $filtered = new self();
        /** @var Product $product */
        foreach ($this as $product) {
            if ($product->isActive()) {
                $filtered->add($product);
            }
        }
        return $filtered;
    }

    public function getTotalPrice(): float
    {
        $total = 0.0;
        /** @var Product $product */
        foreach ($this as $product) {
            $total += $product->getPriceValue();
        }
        return $total;
    }
}
