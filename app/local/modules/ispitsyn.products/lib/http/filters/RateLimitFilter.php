<?php

declare(strict_types=1);

namespace Ispitsyn\Products\Http\Filters;

use Bitrix\Main\DI\ServiceLocator;
use Bitrix\Main\Engine\ActionFilter\Base;
use Bitrix\Main\Error;
use Bitrix\Main\Event;
use Bitrix\Main\EventResult;

/**
 * Фильтр для ограничения количества запросов (Rate Limiting)
 */
class RateLimitFilter extends Base
{
    private string $method;

    public function __construct(string $method)
    {
        $this->method = $method;
        parent::__construct();
    }

    public function onBeforeAction(Event $event): ?EventResult
    {
        $locator = ServiceLocator::getInstance();
        $rateLimiter = $locator->get('ispitsyn.products.rateLimiter');

        if (!$rateLimiter->checkLimit($this->method)) {
            $this->addError(
                new Error(
                    'Rate limit exceeded. Maximum 10 requests per minute.',
                    'RATE_LIMIT_EXCEEDED'
                )
            );

            return new EventResult(EventResult::ERROR, null, null, $this);
        }

        return null;
    }
}
