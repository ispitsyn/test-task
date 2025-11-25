<?php

declare(strict_types=1);

namespace Ispitsyn\Products\Services;

use Bitrix\Main\Data\Cache;

/**
 * Сервис для ограничения количества запросов (Rate Limiting)
 */
class RateLimiter
{
    private const MAX_REQUESTS = 10;
    private const TIME_WINDOW = 60;
    private const CACHE_DIR = '/ispitsyn.products/rate_limit';

    public function checkLimit(string $method): bool
    {
        $userId = $this->getUserIdentifier();
        $cacheKey = md5($method . '_' . $userId);
        $cache = Cache::createInstance();

        if ($cache->initCache(self::TIME_WINDOW, $cacheKey, self::CACHE_DIR)) {
            $data = $cache->getVars();
            $requestCount = $data['count'] ?? 0;
            $startTime = $data['start_time'] ?? time();

            if (time() - $startTime >= self::TIME_WINDOW) {
                $this->resetCounter($cacheKey, $cache);
                return true;
            }

            if ($requestCount >= self::MAX_REQUESTS) {
                return false;
            }

            $this->incrementCounter($cacheKey, $cache, $requestCount + 1, $startTime);
            return true;
        }

        $this->resetCounter($cacheKey, $cache);
        return true;
    }

    private function getUserIdentifier(): string
    {
        global $USER;

        if (isset($USER) && is_object($USER) && $USER->IsAuthorized()) {
            return 'user_' . $USER->GetID();
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($ips[0]);
        } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        }

        return 'ip_' . $ip;
    }

    private function resetCounter(string $cacheKey, Cache $cache): void
    {
        if ($cache->startDataCache(self::TIME_WINDOW, $cacheKey, self::CACHE_DIR)) {
            $data = [
                'count' => 1,
                'start_time' => time(),
            ];
            $cache->endDataCache($data);
        }
    }

    private function incrementCounter(string $cacheKey, Cache $cache, int $newCount, int $startTime): void
    {
        $cache->clean($cacheKey, self::CACHE_DIR);

        if ($cache->startDataCache(self::TIME_WINDOW, $cacheKey, self::CACHE_DIR)) {
            $data = [
                'count' => $newCount,
                'start_time' => $startTime,
            ];
            $cache->endDataCache($data);
        }
    }

    public function getRemainingRequests(string $method): int
    {
        $userId = $this->getUserIdentifier();
        $cacheKey = md5($method . '_' . $userId);
        $cache = Cache::createInstance();

        if ($cache->initCache(self::TIME_WINDOW, $cacheKey, self::CACHE_DIR)) {
            $data = $cache->getVars();
            $requestCount = $data['count'] ?? 0;
            $startTime = $data['start_time'] ?? time();

            if (time() - $startTime >= self::TIME_WINDOW) {
                return self::MAX_REQUESTS;
            }

            return max(0, self::MAX_REQUESTS - $requestCount);
        }

        return self::MAX_REQUESTS;
    }
}
