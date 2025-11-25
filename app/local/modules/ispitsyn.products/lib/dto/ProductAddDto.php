<?php

declare(strict_types=1);

namespace Ispitsyn\Products\Dto;

use Bitrix\Main\HttpRequest;
use Bitrix\Main\Validation\Rule\NotEmpty;
use Bitrix\Main\Validation\Rule\PositiveNumber;

/**
 * DTO для добавления нового товара
 */
final class ProductAddDto
{
    public function __construct(
        #[NotEmpty(errorMessage: 'Product name is required')]
        public ?string $name = null,

        #[PositiveNumber(errorMessage: 'Price must be a positive number')]
        public ?float $price = null,

        #[NotEmpty(errorMessage: 'Article is required')]
        public ?string $article = null,

        public bool $active = true
    ) {
    }

    public static function createFromRequest(HttpRequest $request): self
    {
        $data = $request->getJsonList();

        return new self(
            name: $data->get('name') !== null ? (string)$data->get('name') : null,
            price: $data->get('price') !== null ? (float)$data->get('price') : null,
            article: $data->get('article') !== null ? (string)$data->get('article') : null,
            active: (bool)($data->get('active') ?? true)
        );
    }

    public function toArray(): array
    {
        return [
            'NAME' => $this->name,
            'PRICE' => $this->price,
            'ARTICLE' => $this->article,
            'ACTIVE' => $this->active,
        ];
    }
}
