<?php

declare(strict_types=1);

namespace Ispitsyn\Products\Orm\SyncLog;

use Bitrix\Main\ORM\Objectify\Collection;

/**
 * Коллекция записей лога синхронизации
 *
 * @method SyncLog current()
 * @method SyncLog[] getAll()
 */
class SyncLogCollection extends Collection
{
    /**
     * @return array<int, array{ID: int, TIMESTAMP_X: string, ACTION: string, PRODUCT_ID: int|null, STATUS: string, DETAILS: string|null}>
     */
    public function toApiArray(): array
    {
        $result = [];
        /** @var SyncLog $log */
        foreach ($this as $log) {
            $result[] = $log->toArray();
        }
        return $result;
    }

    public function filterSuccess(): self
    {
        $filtered = new self();
        /** @var SyncLog $log */
        foreach ($this as $log) {
            if ($log->isSuccess()) {
                $filtered->add($log);
            }
        }
        return $filtered;
    }

    public function filterErrors(): self
    {
        $filtered = new self();
        /** @var SyncLog $log */
        foreach ($this as $log) {
            if ($log->isError()) {
                $filtered->add($log);
            }
        }
        return $filtered;
    }

    /**
     * @return array{total: int, success: int, errors: int, skipped: int}
     */
    public function getStats(): array
    {
        $stats = [
            'total' => 0,
            'success' => 0,
            'errors' => 0,
            'skipped' => 0,
        ];

        /** @var SyncLog $log */
        foreach ($this as $log) {
            $stats['total']++;

            if ($log->isSuccess()) {
                $stats['success']++;
            } elseif ($log->isError()) {
                $stats['errors']++;
            } elseif ($log->isSkipped()) {
                $stats['skipped']++;
            }
        }

        return $stats;
    }

    /**
     * @return int[]
     */
    public function getProductIdList(): array
    {
        $ids = [];
        /** @var SyncLog $log */
        foreach ($this as $log) {
            $productId = $log->getProductId();
            if ($productId !== null) {
                $ids[] = $productId;
            }
        }
        return array_unique($ids);
    }
}
