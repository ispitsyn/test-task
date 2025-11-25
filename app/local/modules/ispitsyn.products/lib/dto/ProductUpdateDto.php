<?php

declare(strict_types=1);

namespace Ispitsyn\Products\Dto;

use Bitrix\Main\HttpRequest;
use Bitrix\Main\Validation\Rule\AtLeastOnePropertyNotEmpty;
use Bitrix\Main\Validation\Rule\PositiveNumber;

/**
 * DTO для обновления товара
 */
#[AtLeastOnePropertyNotEmpty([
    'price',
    'active'
], errorMessage: 'At least one field (price or active) must be provided')]
final class ProductUpdateDto
{
    public function __construct(
        #[PositiveNumber(errorMessage: 'Product ID must be a positive number')]
        public ?int $id = null,

        #[PositiveNumber(errorMessage: 'Price must be a positive number')]
        public ?float $price = null,

        public ?bool $active = null
    ) {
    }

    public static function createFromRequest(HttpRequest $request): self
    {
        $data = $request->getJsonList();

        return new self(
            id: $data->get('id') !== null ? (int)$data->get('id') : null,
            price: $data->get('price') !== null ? (float)$data->get('price') : null,
            active: $data->get('active') !== null ? (bool)$data->get('active') : null
        );
    }

    public function toArray(): array
    {
        $data = [];

        if ($this->price !== null) {
            $data['PRICE'] = $this->price;
        }

        if ($this->active !== null) {
            $data['ACTIVE'] = $this->active;
        }

        return $data;
    }
}
