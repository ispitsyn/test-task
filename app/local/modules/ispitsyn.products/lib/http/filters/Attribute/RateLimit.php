<?php

declare(strict_types=1);

namespace Ispitsyn\Products\Http\Filters\Attribute;

use Attribute;
use Bitrix\Main\Engine\ActionFilter\Attribute\FilterAttributeInterface;
use Bitrix\Main\Engine\ActionFilter\FilterType;
use Ispitsyn\Products\Http\Filters\RateLimitFilter;

/**
 * Атрибут для применения Rate Limit фильтра к методу контроллера
 */
#[Attribute(Attribute::TARGET_METHOD)]
final class RateLimit implements FilterAttributeInterface
{
    public function __construct(
        private readonly string $method,
        private readonly FilterType $type = FilterType::EnablePrefilter,
    ) {
    }

    public function getFilters(): array
    {
        if ($this->type->isNegative()) {
            return [RateLimitFilter::class];
        }

        return [new RateLimitFilter($this->method)];
    }

    public function getType(): FilterType
    {
        return $this->type;
    }
}
