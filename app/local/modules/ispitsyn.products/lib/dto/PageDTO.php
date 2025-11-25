<?php

declare(strict_types=1);

namespace Ispitsyn\Products\DTO;

readonly class PageDTO
{
    public function __construct(
        public int $total,
        public array $items,
    ) {
    }
}