<?php

declare(strict_types=1);

namespace Ispitsyn\Products\Orm\Product;

use Bitrix\Iblock\Elements\EO_Products;

/**
 * Entity Object для товара
 *
 * @method int getId()
 * @method string getName()
 * @method Product setName(string $name)
 * @method string getActive()
 * @method Product setActive(string $active)
 * @method \Bitrix\Iblock\ORM\PropertyValue getPrice()
 * @method \Bitrix\Iblock\ORM\PropertyValue getArticle()
 */
class Product extends EO_Products
{
    /**
     * @return array{ID: int, NAME: string, PRICE: float, ARTICLE: string, ACTIVE: bool}
     */
    public function toArray(): array
    {
        return [
            'ID' => $this->getId(),
            'NAME' => $this->getName(),
            'PRICE' => (float)($this->getPrice()?->getValue() ?? 0),
            'ARTICLE' => (string)($this->getArticle()?->getValue() ?? ''),
            'ACTIVE' => $this->getActive() === 'Y',
        ];
    }

    public function isActive(): bool
    {
        return $this->getActive() === 'Y';
    }

    public function setActiveFlag(bool $active): self
    {
        $this->setActive($active ? 'Y' : 'N');
        return $this;
    }

    public function getPriceValue(): float
    {
        return (float)($this->getPrice()?->getValue() ?? 0);
    }

    public function getArticleValue(): string
    {
        return (string)($this->getArticle()?->getValue() ?? '');
    }
}
