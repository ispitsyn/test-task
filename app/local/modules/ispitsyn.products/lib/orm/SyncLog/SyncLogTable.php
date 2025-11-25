<?php

declare(strict_types=1);

namespace Ispitsyn\Products\Orm\SyncLog;

use Bitrix\Main\ArgumentException;
use Bitrix\Main\Entity;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\ORM\Data\AddResult;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Data\DeleteResult;
use Bitrix\Main\ORM\Data\UpdateResult;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;
use Bitrix\Main\ORM\Fields\TextField;
use Bitrix\Main\ORM\Fields\Validators\LengthValidator;
use Bitrix\Main\ORM\Query\Result;
use Bitrix\Main\SystemException;
use Bitrix\Main\Type\DateTime;

/**
 * ORM таблица для логов синхронизации
 *
 * @method static Result getList(array $parameters = [])
 * @method static AddResult add(array $data)
 * @method static UpdateResult update($primary, array $data)
 * @method static DeleteResult delete($primary)
 */
class SyncLogTable extends DataManager
{
    public const STATUS_SUCCESS = 'success';
    public const STATUS_ERROR = 'error';
    public const STATUS_SKIPPED = 'skipped';

    public const ACTION_CREATE = 'create';
    public const ACTION_UPDATE = 'update';
    public const ACTION_DELETE = 'delete';

    public static function getTableName(): string
    {
        return 'b_rest_sync_log';
    }

    public static function getObjectClass(): string
    {
        return SyncLog::class;
    }

    public static function getCollectionClass(): string
    {
        return SyncLogCollection::class;
    }

    /**
     * @throws SystemException
     */
    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))
                ->configurePrimary()
                ->configureAutocomplete(),

            (new DatetimeField('TIMESTAMP_X'))
                ->configureRequired()
                ->configureDefaultValue(function () {
                    return new DateTime();
                }),

            (new StringField('ACTION'))
                ->configureRequired()
                ->configureSize(50)
                ->addValidator(new LengthValidator(1, 50))
                ->addValidator(function ($value) {
                    $allowedActions = [
                        self::ACTION_CREATE,
                        self::ACTION_UPDATE,
                        self::ACTION_DELETE,
                    ];

                    if (!in_array($value, $allowedActions, true)) {
                        return sprintf(
                            'Недопустимое значение ACTION. Разрешены: %s',
                            implode(', ', $allowedActions)
                        );
                    }

                    return true;
                }),

            (new IntegerField('PRODUCT_ID')),

            (new StringField('STATUS'))
                ->configureRequired()
                ->configureSize(50)
                ->addValidator(new LengthValidator(1, 50))
                ->addValidator(function ($value) {
                    $allowedStatuses = [
                        self::STATUS_SUCCESS,
                        self::STATUS_ERROR,
                        self::STATUS_SKIPPED,
                    ];

                    if (!in_array($value, $allowedStatuses, true)) {
                        return sprintf(
                            'Недопустимое значение STATUS. Разрешены: %s',
                            implode(', ', $allowedStatuses)
                        );
                    }

                    return true;
                }),

            (new TextField('DETAILS')),
        ];
    }

    public static function log(
        string $action,
        ?int $productId,
        string $status,
        ?string $details = null
    ): AddResult {
        $fields = [
            'ACTION' => $action,
            'PRODUCT_ID' => $productId,
            'STATUS' => $status,
        ];

        if ($details !== null) {
            $fields['DETAILS'] = $details;
        }

        return self::add($fields);
    }

    /**
     * Групповое логирование (один INSERT запрос)
     *
     * @param array $entries Массив записей [['action' => ..., 'productId' => ..., 'status' => ..., 'details' => ...], ...]
     * @return array{success: bool, count: int, errors: array}
     */
    public static function logBatch(array $entries): array
    {
        if (empty($entries)) {
            return ['success' => true, 'count' => 0, 'errors' => []];
        }

        $collection = new SyncLogCollection();
        $errors = [];

        foreach ($entries as $index => $entry) {
            try {
                $log = self::createObject();
                $log->setAction($entry['action'] ?? self::ACTION_CREATE);
                $log->setProductId($entry['productId'] ?? null);
                $log->setStatus($entry['status'] ?? self::STATUS_SUCCESS);

                if (isset($entry['details'])) {
                    $log->setDetails($entry['details']);
                }

                $collection->add($log);
            } catch (\Exception $e) {
                $errors[] = [
                    'index' => $index,
                    'error' => $e->getMessage(),
                ];
            }
        }

        if ($collection->isEmpty()) {
            return [
                'success' => false,
                'count' => 0,
                'errors' => $errors,
            ];
        }

        try {
            $result = $collection->save(true);

            return [
                'success' => $result->isSuccess(),
                'count' => $collection->count(),
                'errors' => $errors,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'count' => 0,
                'errors' => array_merge($errors, [['error' => $e->getMessage()]]),
            ];
        }
    }

    /**
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    public static function getStatistics(?DateTime $dateFrom = null, ?DateTime $dateTo = null): array
    {
        $filter = [];

        if ($dateFrom !== null) {
            $filter['>=TIMESTAMP_X'] = $dateFrom;
        }

        if ($dateTo !== null) {
            $filter['<=TIMESTAMP_X'] = $dateTo;
        }

        $result = self::getList([
            'select' => [
                'ACTION',
                'STATUS',
                'CNT',
            ],
            'filter' => $filter,
            'runtime' => [
                new Entity\ExpressionField('CNT', 'COUNT(*)'),
            ],
            'group' => ['ACTION', 'STATUS'],
        ]);

        $stats = [];
        while ($row = $result->fetch()) {
            $action = $row['ACTION'];
            $status = $row['STATUS'];
            $count = (int)$row['CNT'];

            if (!isset($stats[$action])) {
                $stats[$action] = [];
            }

            $stats[$action][$status] = $count;
        }

        return $stats;
    }

    /**
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    public static function cleanup(int $daysToKeep = 30): int
    {
        $dateLimit = new DateTime();
        $dateLimit->add("-{$daysToKeep} days");

        $result = self::getList([
            'select' => ['ID'],
            'filter' => ['<TIMESTAMP_X' => $dateLimit],
        ]);

        $deletedCount = 0;
        while ($row = $result->fetch()) {
            $deleteResult = self::delete($row['ID']);
            if ($deleteResult->isSuccess()) {
                $deletedCount++;
            }
        }

        return $deletedCount;
    }
}
