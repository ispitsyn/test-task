<?php

declare(strict_types=1);

namespace Ispitsyn\Products\Orm\SyncLog;

use Bitrix\Main\ORM\Objectify\EntityObject;
use Bitrix\Main\Type\DateTime;

/**
 * Entity Object для записи лога синхронизации
 *
 * @method int getId()
 * @method DateTime getTimestampX()
 * @method SyncLog setTimestampX(DateTime $timestamp)
 * @method string getAction()
 * @method SyncLog setAction(string $action)
 * @method int|null getProductId()
 * @method SyncLog setProductId(?int $productId)
 * @method string getStatus()
 * @method SyncLog setStatus(string $status)
 * @method string|null getDetails()
 * @method SyncLog setDetails(?string $details)
 */
class SyncLog extends EntityObject
{
    /**
     * @return array{ID: int, TIMESTAMP_X: string, ACTION: string, PRODUCT_ID: int|null, STATUS: string, DETAILS: string|null}
     */
    public function toArray(): array
    {
        return [
            'ID' => $this->getId(),
            'TIMESTAMP_X' => $this->getTimestampX()?->toString() ?? '',
            'ACTION' => $this->getAction(),
            'PRODUCT_ID' => $this->getProductId(),
            'STATUS' => $this->getStatus(),
            'DETAILS' => $this->getDetails(),
        ];
    }

    public function isSuccess(): bool
    {
        return $this->getStatus() === SyncLogTable::STATUS_SUCCESS;
    }

    public function isError(): bool
    {
        return $this->getStatus() === SyncLogTable::STATUS_ERROR;
    }

    public function isSkipped(): bool
    {
        return $this->getStatus() === SyncLogTable::STATUS_SKIPPED;
    }

    public function isCreateAction(): bool
    {
        return $this->getAction() === SyncLogTable::ACTION_CREATE;
    }

    public function isUpdateAction(): bool
    {
        return $this->getAction() === SyncLogTable::ACTION_UPDATE;
    }

    public function isDeleteAction(): bool
    {
        return $this->getAction() === SyncLogTable::ACTION_DELETE;
    }
}
