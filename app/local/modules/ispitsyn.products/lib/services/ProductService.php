<?php

declare(strict_types=1);

namespace Ispitsyn\Products\Services;

use Bitrix\Main\ArgumentException;
use Bitrix\Main\Data\Cache;
use Bitrix\Main\Loader;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use Ispitsyn\Products\Orm\Product\Product;
use Ispitsyn\Products\Orm\Product\ProductCollection;
use Ispitsyn\Products\Orm\Product\ProductTable;

Loader::includeModule('iblock');

/**
 * Сервис для работы с товарами инфоблока
 */
class ProductService
{
    private const CACHE_TTL = 300;
    private const CACHE_DIR = '/ispitsyn.products/list';

    /**
     * @param array $data Данные товара (NAME, PRICE, ARTICLE, ACTIVE)
     * @return array Результат с ключами: success, id (при успехе), error (при ошибке)
     */
    public function add(array $data): array
    {
        $validationResult = $this->validateProductData($data, true);
        if (!$validationResult['success']) {
            return $validationResult;
        }

        try {
            $product = ProductTable::createObject();

            $product->setName($data['NAME']);
            $product->setActive($data['ACTIVE'] ? 'Y' : 'N');
            $product->setPrice((float)$data['PRICE']);
            $product->setArticle($data['ARTICLE']);

            $result = $product->save();

            if ($result->isSuccess()) {
                $this->clearCache();

                return [
                    'success' => true,
                    'id' => $product->getId(),
                ];
            }

            return [
                'success' => false,
                'error' => implode(', ', $result->getErrorMessages()),
            ];
        } catch (SystemException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Групповое добавление товаров (один INSERT запрос)
     *
     * @param array $items Массив данных товаров [['NAME' => ..., 'PRICE' => ..., 'ARTICLE' => ..., 'ACTIVE' => ...], ...]
     * @return array Результат с ключами: success, created (количество), errors (массив ошибок)
     */
    public function addBatch(array $items): array
    {
        if (empty($items)) {
            return ['success' => true, 'created' => 0, 'errors' => []];
        }

        $collection = new ProductCollection();
        $errors = [];
        $validCount = 0;

        foreach ($items as $index => $data) {
            $validationResult = $this->validateProductData($data, true);
            if (!$validationResult['success']) {
                $errors[] = [
                    'index' => $index,
                    'article' => $data['ARTICLE'] ?? null,
                    'error' => $validationResult['error'],
                ];
                continue;
            }

            try {
                $product = ProductTable::createObject();
                $product->setName($data['NAME']);
                $product->setActive($data['ACTIVE'] ? 'Y' : 'N');
                $product->setPrice((float)$data['PRICE']);
                $product->setArticle($data['ARTICLE']);

                $collection->add($product);
                $validCount++;
            } catch (SystemException $e) {
                $errors[] = [
                    'index' => $index,
                    'article' => $data['ARTICLE'] ?? null,
                    'error' => $e->getMessage(),
                ];
            }
        }

        if ($collection->isEmpty()) {
            return [
                'success' => false,
                'created' => 0,
                'errors' => $errors,
            ];
        }

        try {
            $result = $collection->save(true);

            if ($result->isSuccess()) {
                $this->clearCache();

                return [
                    'success' => true,
                    'created' => $validCount,
                    'errors' => $errors,
                ];
            }

            return [
                'success' => false,
                'created' => 0,
                'errors' => array_merge($errors, [
                    ['error' => implode(', ', $result->getErrorMessages())]
                ]),
            ];
        } catch (SystemException $e) {
            return [
                'success' => false,
                'created' => 0,
                'errors' => array_merge($errors, [
                    ['error' => $e->getMessage()]
                ]),
            ];
        }
    }

    /**
     * @param array $filter Параметры фильтрации (PRICE_FROM, PRICE_TO)
     * @param int $limit Количество элементов на странице
     * @param int $offset Смещение для пагинации
     * @param array $select Список полей для выборки
     * @return array Массив с ключами: items, total
     * @throws ArgumentException
     */
    public function getList(array $filter = [], int $limit = 20, int $offset = 0, array $select = []): array
    {
        $cacheKey = md5(serialize([
            'filter' => $filter,
            'limit' => $limit,
            'offset' => $offset,
            'select' => $select,
        ]));

        $cache = Cache::createInstance();

        if ($cache->initCache(self::CACHE_TTL, $cacheKey, self::CACHE_DIR)) {
            return $cache->getVars();
        }

        if (!$cache->startDataCache()) {
            return ['items' => [], 'total' => 0];
        }

        try {
            $ormFilter = [];

            if (isset($filter['PRICE_FROM'])) {
                $ormFilter['>=PRICE.VALUE'] = (float)$filter['PRICE_FROM'];
            }
            if (isset($filter['PRICE_TO'])) {
                $ormFilter['<=PRICE.VALUE'] = (float)$filter['PRICE_TO'];
            }

            $defaultSelect = ['ID', 'NAME', 'ACTIVE', 'PRICE', 'ARTICLE'];
            $selectFields = !empty($select) ? $select : $defaultSelect;

            $countResult = ProductTable::getList([
                'select' => ['CNT'],
                'filter' => $ormFilter,
                'runtime' => [
                    new \Bitrix\Main\ORM\Fields\ExpressionField('CNT', 'COUNT(*)'),
                ],
            ])->fetch();

            $total = (int)($countResult['CNT'] ?? 0);

            $collection = ProductTable::getList([
                'select' => $selectFields,
                'filter' => $ormFilter,
                'order' => ['ID' => 'ASC'],
                'limit' => $limit,
                'offset' => $offset,
            ])->fetchCollection();

            $items = $collection->toApiArray();

            $result = [
                'items' => $items,
                'total' => $total,
            ];

            $cache->endDataCache($result);

            return $result;
        } catch (SystemException $e) {
            $cache->abortDataCache();
            throw new ArgumentException($e->getMessage());
        }
    }

    /**
     * @param array $data Данные для валидации
     * @param bool $isNew Флаг создания нового товара
     * @return array Результат валидации
     */
    private function validateProductData(array $data, bool $isNew): array
    {
        if ($isNew) {
            $requiredFields = ['NAME', 'PRICE', 'ARTICLE', 'ACTIVE'];
            foreach ($requiredFields as $field) {
                if (!isset($data[$field])) {
                    return [
                        'success' => false,
                        'error' => "Field '{$field}' is required",
                    ];
                }
            }

            if (!is_string($data['NAME']) || trim($data['NAME']) === '') {
                return [
                    'success' => false,
                    'error' => 'Field NAME must be a non-empty string',
                ];
            }

            if (!is_string($data['ARTICLE']) || trim($data['ARTICLE']) === '') {
                return [
                    'success' => false,
                    'error' => 'Field ARTICLE must be a non-empty string',
                ];
            }
        }

        if (isset($data['PRICE'])) {
            if (!is_numeric($data['PRICE']) || (float)$data['PRICE'] < 0) {
                return [
                    'success' => false,
                    'error' => 'Field PRICE must be a positive number',
                ];
            }
        }

        if (isset($data['ACTIVE'])) {
            if (!is_bool($data['ACTIVE']) && $data['ACTIVE'] !== 'Y' && $data['ACTIVE'] !== 'N') {
                return [
                    'success' => false,
                    'error' => 'Field ACTIVE must be boolean or Y/N',
                ];
            }
        }

        return ['success' => true];
    }

    public function clearCache(): void
    {
        $cache = Cache::createInstance();
        $cache->cleanDir(self::CACHE_DIR);
    }

    /**
     * @param int $id ID товара
     * @param array $data Данные для обновления (PRICE, ACTIVE)
     * @param bool $skipExistsCheck Пропустить проверку существования (использовать wakeUp)
     * @return array Результат с ключами: success, error (при ошибке)
     */
    public function update(int $id, array $data, bool $skipExistsCheck = false): array
    {
        try {
            $validationResult = $this->validateProductData($data, false);
            if (!$validationResult['success']) {
                return $validationResult;
            }

            if ($skipExistsCheck) {
                $product = Product::wakeUp($id);
            } else {
                $product = ProductTable::getById($id)->fetchObject();

                if (!$product) {
                    return [
                        'success' => false,
                        'error' => 'Product not found',
                    ];
                }
            }

            if (isset($data['ACTIVE'])) {
                $product->setActive($data['ACTIVE'] ? 'Y' : 'N');
            }

            if (isset($data['PRICE'])) {
                $product->setPrice((float)$data['PRICE']);
            }

            $result = $product->save();

            if ($result->isSuccess()) {
                $this->clearCache();

                return [
                    'success' => true,
                ];
            }

            return [
                'success' => false,
                'error' => implode(', ', $result->getErrorMessages()),
            ];
        } catch (SystemException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Групповое обновление товаров
     *
     * @param array $items Массив данных [id => ['PRICE' => ..., 'ACTIVE' => ...], ...]
     * @return array Результат с ключами: success, updated, errors
     */
    public function updateBatch(array $items): array
    {
        if (empty($items)) {
            return ['success' => true, 'updated' => 0, 'errors' => []];
        }

        $errors = [];
        $updatedCount = 0;

        $ids = array_keys($items);
        $collection = ProductCollection::wakeUp($ids);

        foreach ($collection as $product) {
            $id = $product->getId();
            $data = $items[$id] ?? null;

            if ($data === null) {
                continue;
            }

            $validationResult = $this->validateProductData($data, false);
            if (!$validationResult['success']) {
                $errors[] = [
                    'id' => $id,
                    'error' => $validationResult['error'],
                ];
                continue;
            }

            try {
                if (isset($data['ACTIVE'])) {
                    $product->setActive($data['ACTIVE'] ? 'Y' : 'N');
                }

                if (isset($data['PRICE'])) {
                    $product->setPrice((float)$data['PRICE']);
                }

                $updatedCount++;
            } catch (SystemException $e) {
                $errors[] = [
                    'id' => $id,
                    'error' => $e->getMessage(),
                ];
            }
        }

        if ($updatedCount === 0) {
            return [
                'success' => empty($errors),
                'updated' => 0,
                'errors' => $errors,
            ];
        }

        try {
            $result = $collection->save(true);

            if ($result->isSuccess()) {
                $this->clearCache();

                return [
                    'success' => true,
                    'updated' => $updatedCount,
                    'errors' => $errors,
                ];
            }

            return [
                'success' => false,
                'updated' => 0,
                'errors' => array_merge($errors, [
                    ['error' => implode(', ', $result->getErrorMessages())]
                ]),
            ];
        } catch (SystemException $e) {
            return [
                'success' => false,
                'updated' => 0,
                'errors' => array_merge($errors, [
                    ['error' => $e->getMessage()]
                ]),
            ];
        }
    }

    /**
     * @param string $article Артикул товара
     * @return array|null Данные товара или null если не найден
     */
    public function getByArticle(string $article): ?array
    {
        try {
            $product = ProductTable::getList([
                'select' => ['ID', 'NAME', 'ACTIVE', 'PRICE', 'ARTICLE'],
                'filter' => ['=ARTICLE.VALUE' => $article],
                'limit' => 1,
            ])->fetchObject();

            if ($product) {
                return $product->toArray();
            }

            return null;
        } catch (SystemException $e) {
            return null;
        }
    }

    /**
     * Получение товаров по списку артикулов (оптимизированный batch-запрос)
     *
     * @param array $articles Массив артикулов
     * @return array Ассоциативный массив [артикул => данные товара]
     */
    public function getByArticles(array $articles): array
    {
        if (empty($articles)) {
            return [];
        }

        try {
            $collection = ProductTable::getList([
                'select' => ['ID', 'NAME', 'ACTIVE', 'PRICE', 'ARTICLE'],
                'filter' => ['=ARTICLE.VALUE' => $articles],
            ])->fetchCollection();

            $result = [];
            foreach ($collection as $product) {
                $articleValue = $product->getArticle()?->getValue();
                if ($articleValue !== null) {
                    $result[$articleValue] = $product->toArray();
                }
            }

            return $result;
        } catch (SystemException $e) {
            return [];
        }
    }

    /**
     * @param int $id ID товара
     * @return Product|null
     */
    public function getById(int $id): ?Product
    {
        try {
            return ProductTable::getById($id)->fetchObject();
        } catch (SystemException $e) {
            return null;
        }
    }

    /**
     * @param int $id ID товара
     * @return array Результат с ключами: success, error (при ошибке)
     */
    public function delete(int $id): array
    {
        try {
            $product = ProductTable::getById($id)->fetchObject();

            if (!$product) {
                return [
                    'success' => false,
                    'error' => 'Product not found',
                ];
            }

            $result = $product->delete();

            if ($result->isSuccess()) {
                $this->clearCache();

                return [
                    'success' => true,
                ];
            }

            return [
                'success' => false,
                'error' => implode(', ', $result->getErrorMessages()),
            ];
        } catch (SystemException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}
