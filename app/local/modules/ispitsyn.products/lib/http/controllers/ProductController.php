<?php

declare(strict_types=1);

namespace Ispitsyn\Products\Http\Controllers;

use Bitrix\Main\DI\ServiceLocator;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Engine\JsonController;
use Bitrix\Main\Engine\Response\Json;
use Bitrix\Main\Validation\Engine\AutoWire\ValidationParameter;
use Exception;
use Ispitsyn\Products\Dto\ProductAddDto;
use Ispitsyn\Products\Dto\ProductListDto;
use Ispitsyn\Products\Dto\ProductUpdateDto;
use Ispitsyn\Products\Http\Filters\RateLimitFilter;
use Ispitsyn\Products\Services\ProductService;

/**
 * REST контроллер для управления товарами
 */
class ProductController extends JsonController
{
    private ProductService $productService;

    public function __construct()
    {
        parent::__construct();
        $locator = ServiceLocator::getInstance();
        $this->productService = $locator->get('ispitsyn.products.productService');
    }

    public function configureActions(): array
    {
        return [
            'list' => [
                'prefilters' => [
                    ActionFilter\Authentication::class,
                    new ActionFilter\HttpMethod([
                        ActionFilter\HttpMethod::METHOD_GET,
                        ActionFilter\HttpMethod::METHOD_POST
                    ]),
                    new RateLimitFilter('catalog.products.list'),
                ],
            ],
            'add' => [
                'prefilters' => [
                    ActionFilter\Authentication::class,
                    new ActionFilter\HttpMethod([
                        ActionFilter\HttpMethod::METHOD_POST
                    ]),
                ],
            ],
            'update' => [
                'prefilters' => [
                    ActionFilter\Authentication::class,
                    new ActionFilter\HttpMethod([
                        ActionFilter\HttpMethod::METHOD_POST,
                        ActionFilter\HttpMethod::METHOD_PATCH
                    ]),
                ],
            ],
        ];
    }

    public function getAutoWiredParameters(): array
    {
        return [
            new ValidationParameter(
                ProductListDto::class,
                fn() => ProductListDto::createFromRequest($this->getRequest())
            ),
            new ValidationParameter(
                ProductAddDto::class,
                fn() => ProductAddDto::createFromRequest($this->getRequest())
            ),
            new ValidationParameter(
                ProductUpdateDto::class,
                fn() => ProductUpdateDto::createFromRequest($this->getRequest())
            ),
        ];
    }

    public function listAction(ProductListDto $dto): Json
    {
        try {
            $result = $this->productService->getList(
                $dto->getFilter(),
                $dto->limit,
                $dto->offset,
                $dto->getFilteredFields()
            );

            return new Json([
                'status' => 'success',
                'data' => [
                    'items' => $result['items'],
                    'total' => $result['total'],
                    'limit' => $dto->limit,
                    'offset' => $dto->offset,
                ],
            ]);
        } catch (Exception $e) {
            return new Json([
                'status' => 'error',
                'error' => [
                    'code' => 'INTERNAL_ERROR',
                    'message' => $e->getMessage(),
                ],
            ]);
        }
    }

    public function addAction(ProductAddDto $dto): Json
    {
        try {
            $result = $this->productService->add($dto->toArray());

            if ($result['success']) {
                return new Json([
                    'status' => 'success',
                    'data' => [
                        'id' => $result['id'],
                    ],
                    'message' => 'Product created successfully',
                ]);
            }

            return new Json([
                'status' => 'error',
                'error' => [
                    'code' => 'ADD_FAILED',
                    'message' => $result['error'],
                ],
            ]);
        } catch (Exception $e) {
            return new Json([
                'status' => 'error',
                'error' => [
                    'code' => 'INTERNAL_ERROR',
                    'message' => $e->getMessage(),
                ],
            ]);
        }
    }

    public function updateAction(ProductUpdateDto $dto): Json
    {
        try {
            $result = $this->productService->update($dto->id, $dto->toArray());

            if ($result['success']) {
                return new Json([
                    'status' => 'success',
                    'message' => 'Product updated successfully',
                ]);
            }

            return new Json([
                'status' => 'error',
                'error' => [
                    'code' => 'UPDATE_FAILED',
                    'message' => $result['error'],
                ],
            ]);
        } catch (Exception $e) {
            return new Json([
                'status' => 'error',
                'error' => [
                    'code' => 'INTERNAL_ERROR',
                    'message' => $e->getMessage(),
                ],
            ]);
        }
    }
}
