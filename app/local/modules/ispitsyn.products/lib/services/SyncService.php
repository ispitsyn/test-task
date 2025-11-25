<?php

declare(strict_types=1);

namespace Ispitsyn\Products\Services;

use Bitrix\Main\ArgumentException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use Bitrix\Main\Web\HttpClient;
use Exception;
use Ispitsyn\Products\Orm\SyncLog\SyncLogTable;

/**
 * Сервис для синхронизации товаров с внешним API
 */
class SyncService
{
    private ProductService $productService;
    private HttpClient $httpClient;

    public function __construct(
        ProductService $productService,
        HttpClient $httpClient
    ) {
        $this->productService = $productService;
        $this->httpClient = $httpClient;
    }

    /**
     * @param string $apiUrl URL внешнего API
     * @param string $token Bearer токен для авторизации
     * @return array Результат синхронизации с статистикой
     */
    public function syncProducts(string $apiUrl, string $token): array
    {
        $stats = [
            'total' => 0,
            'created' => 0,
            'updated' => 0,
            'errors' => 0,
            'skipped' => 0,
        ];

        try {
            $products = $this->fetchProductsFromApi($apiUrl, $token);

            if ($products === null) {
                return [
                    'success' => false,
                    'error' => 'Failed to fetch products from API',
                    'stats' => $stats,
                ];
            }

            $stats['total'] = count($products);

            $articles = array_filter(array_column($products, 'id'), fn($id) => $id !== null);
            $existingProducts = $this->productService->getByArticles(
                array_map('strval', $articles)
            );

            $toCreate = [];
            $toUpdate = [];
            $logEntries = [];

            foreach ($products as $productData) {
                if (!isset($productData['id']) || !isset($productData['title'])) {
                    $stats['skipped']++;
                    $logEntries[] = [
                        'action' => SyncLogTable::ACTION_CREATE,
                        'productId' => null,
                        'status' => SyncLogTable::STATUS_SKIPPED,
                        'details' => 'Missing required fields: id or title',
                    ];
                    continue;
                }

                $article = (string)$productData['id'];
                $existingProduct = $existingProducts[$article] ?? null;

                if ($existingProduct !== null) {
                    $toUpdate[$existingProduct['ID']] = [
                        'PRICE' => (float)($productData['price'] ?? 0),
                        'ACTIVE' => ((int)($productData['stock'] ?? 0)) > 0,
                        '_meta' => [
                            'article' => $article,
                            'stock' => (int)($productData['stock'] ?? 0),
                        ],
                    ];
                } else {
                    $toCreate[] = [
                        'NAME' => $productData['title'],
                        'PRICE' => (float)($productData['price'] ?? 0),
                        'ARTICLE' => $article,
                        'ACTIVE' => ((int)($productData['stock'] ?? 0)) > 0,
                    ];
                }
            }

            if (!empty($toCreate)) {
                $createResult = $this->productService->addBatch($toCreate);
                $stats['created'] = $createResult['created'];
                $stats['errors'] += count($createResult['errors']);

                for ($i = 0; $i < $createResult['created']; $i++) {
                    $logEntries[] = [
                        'action' => SyncLogTable::ACTION_CREATE,
                        'productId' => null,
                        'status' => SyncLogTable::STATUS_SUCCESS,
                        'details' => "Created product: {$toCreate[$i]['NAME']} (Article: {$toCreate[$i]['ARTICLE']})",
                    ];
                }

                foreach ($createResult['errors'] as $error) {
                    $logEntries[] = [
                        'action' => SyncLogTable::ACTION_CREATE,
                        'productId' => null,
                        'status' => SyncLogTable::STATUS_ERROR,
                        'details' => "Failed to create: {$error['error']}",
                    ];
                }
            }

            if (!empty($toUpdate)) {
                $updateData = [];
                foreach ($toUpdate as $id => $data) {
                    $updateData[$id] = [
                        'PRICE' => $data['PRICE'],
                        'ACTIVE' => $data['ACTIVE'],
                    ];
                }

                $updateResult = $this->productService->updateBatch($updateData);
                $stats['updated'] = $updateResult['updated'];
                $stats['errors'] += count($updateResult['errors']);

                foreach ($toUpdate as $id => $data) {
                    $hasError = false;
                    foreach ($updateResult['errors'] as $error) {
                        if (($error['id'] ?? null) === $id) {
                            $hasError = true;
                            break;
                        }
                    }

                    if (!$hasError) {
                        $logEntries[] = [
                            'action' => SyncLogTable::ACTION_UPDATE,
                            'productId' => $id,
                            'status' => SyncLogTable::STATUS_SUCCESS,
                            'details' => "Updated product ID {$id}: price={$data['PRICE']}, stock={$data['_meta']['stock']}",
                        ];
                    }
                }

                foreach ($updateResult['errors'] as $error) {
                    $logEntries[] = [
                        'action' => SyncLogTable::ACTION_UPDATE,
                        'productId' => $error['id'] ?? null,
                        'status' => SyncLogTable::STATUS_ERROR,
                        'details' => "Failed to update: {$error['error']}",
                    ];
                }
            }

            if (!empty($logEntries)) {
                SyncLogTable::logBatch($logEntries);
            }

            return [
                'success' => true,
                'stats' => $stats,
            ];
        } catch (Exception $e) {
            SyncLogTable::log(
                SyncLogTable::ACTION_CREATE,
                null,
                SyncLogTable::STATUS_ERROR,
                'Sync failed: ' . $e->getMessage()
            );

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'stats' => $stats,
            ];
        }
    }

    private function fetchProductsFromApi(string $apiUrl, string $token): ?array
    {
        $this->httpClient->setHeader('Authorization', 'Bearer ' . $token);
        $this->httpClient->setHeader('Accept', 'application/json');

        try {
            $response = $this->httpClient->get($apiUrl);

            if ($response === false) {
                $errors = $this->httpClient->getError();
                $errorMessage = is_array($errors) ? implode(', ', $errors) : 'Unknown error';

                error_log('API request failed: ' . $errorMessage);
                return null;
            }

            $status = $this->httpClient->getStatus();
            if ($status < 200 || $status >= 300) {
                error_log("API returned error status: {$status}");
                return null;
            }

            $data = json_decode($response, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                error_log('Failed to parse JSON response: ' . json_last_error_msg());
                return null;
            }

            if (!is_array($data)) {
                error_log('API response is not an array');
                return null;
            }

            return $data;
        } catch (Exception $e) {
            error_log('API request exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    public function getLastSyncStatistics(): array
    {
        return SyncLogTable::getStatistics();
    }

    /**
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    public function getSyncHistory(int $limit = 100, int $offset = 0): array
    {
        $result = SyncLogTable::getList([
            'order' => ['TIMESTAMP_X' => 'DESC'],
            'limit' => $limit,
            'offset' => $offset,
        ]);

        $items = [];
        while ($row = $result->fetch()) {
            $items[] = $row;
        }

        return $items;
    }
}
