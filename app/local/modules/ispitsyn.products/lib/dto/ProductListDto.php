<?php

declare(strict_types=1);

namespace Ispitsyn\Products\Dto;

use Bitrix\Main\HttpRequest;
use Bitrix\Main\Validation\Rule\Min;
use Bitrix\Main\Validation\Rule\Range;
use InvalidArgumentException;

/**
 * DTO для получения списка товаров
 */
final class ProductListDto
{
    public function __construct(
        #[Range(min: 1, max: 100, errorMessage: 'Limit must be between 1 and 100')]
        public int $limit = 20,

        #[Min(min: 0, errorMessage: 'Offset must be non-negative')]
        public int $offset = 0,

        public ?float $priceFrom = null,

        public ?float $priceTo = null,

        public array $fields = []
    ) {
        if ($this->priceFrom !== null && $this->priceFrom <= 0) {
            throw new InvalidArgumentException('Price from must be a positive number');
        }
        if ($this->priceTo !== null && $this->priceTo <= 0) {
            throw new InvalidArgumentException('Price to must be a positive number');
        }
    }

    public static function createFromRequest(HttpRequest $request): self
    {
        $jsonData = $request->getJsonList();
        $useJson = $jsonData->count() > 0;

        $get = static fn(string $key) => $useJson
            ? $jsonData->get($key)
            : $request->get($key);

        return new self(
            limit: (int)($get('limit') ?? 20),
            offset: (int)($get('offset') ?? 0),
            priceFrom: $get('priceFrom') !== null ? (float)$get('priceFrom') : null,
            priceTo: $get('priceTo') !== null ? (float)$get('priceTo') : null,
            fields: (array)($get('fields') ?? [])
        );
    }

    public function getFilteredFields(): array
    {
        $allowedFields = ['ID', 'NAME', 'PROPERTY_PRICE', 'PROPERTY_ARTICLE', 'ACTIVE'];
        $select = [];

        if (!empty($this->fields)) {
            foreach ($this->fields as $field) {
                if (in_array($field, $allowedFields, true)) {
                    $select[] = $field;
                }
            }
        }

        return $select;
    }

    public function getFilter(): array
    {
        $filter = [];

        if ($this->priceFrom !== null) {
            $filter['PRICE_FROM'] = $this->priceFrom;
        }

        if ($this->priceTo !== null) {
            $filter['PRICE_TO'] = $this->priceTo;
        }

        return $filter;
    }
}
