<?php

declare(strict_types=1);

namespace Afree\Catalog\Http;

use Afree\Catalog\Application\Products\ArchiveProduct;
use Afree\Catalog\Application\Products\CreateProduct;
use Afree\Catalog\Application\Products\GetProduct;
use Afree\Catalog\Application\Products\ListProducts;
use Afree\Catalog\Application\Products\UpdateProduct;
use Afree\Catalog\Domain\ProductStatus;
use Afree\Catalog\Domain\ProductType;
use Afree\Catalog\Infrastructure\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Thin controller: validation and HTTP mapping only, the rules live in the use cases. */
final class ProductController
{
    use MapsCatalogErrors;

    public function index(Request $request, ListProducts $listProducts): JsonResponse
    {
        /** @var array{q?: string, type?: string, status?: string, category_id?: string, per_page?: int|string} $filters */
        $filters = $request->validate([
            'q' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', 'string', Rule::in(ProductType::values())],
            'status' => ['sometimes', 'string', Rule::in(ProductStatus::values())],
            'category_id' => ['sometimes', 'uuid'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $productPage = $listProducts([
            'q' => $filters['q'] ?? null,
            'type' => $filters['type'] ?? null,
            'status' => $filters['status'] ?? null,
            'category_id' => $filters['category_id'] ?? null,
            'per_page' => isset($filters['per_page']) ? (int) $filters['per_page'] : null,
        ]);

        /** @var list<Product> $products */
        $products = $productPage->items();

        return new JsonResponse([
            'data' => array_map(static fn (Product $product): array => $product->toApiArray(), $products),
            'meta' => [
                'current_page' => $productPage->currentPage(),
                'per_page' => $productPage->perPage(),
                'total' => $productPage->total(),
                'last_page' => $productPage->lastPage(),
            ],
        ]);
    }

    public function store(Request $request, CreateProduct $createProduct): JsonResponse
    {
        /** @var array<string, mixed> $productData */
        $productData = $request->validate(ProductValidationRules::forCreation());
        $actorId = $this->actorId($request);

        $product = $this->mapCatalogErrors(static fn (): Product => $createProduct($productData, $actorId));

        return new JsonResponse(['data' => $product->toApiArray()], 201);
    }

    public function show(string $product, GetProduct $getProduct): JsonResponse
    {
        return new JsonResponse(['data' => $getProduct($product)->toApiArray()]);
    }

    public function update(string $product, Request $request, UpdateProduct $updateProduct): JsonResponse
    {
        /** @var array<string, mixed> $productData */
        $productData = $request->validate(ProductValidationRules::forUpdate());
        $actorId = $this->actorId($request);

        $updatedProduct = $this->mapCatalogErrors(static fn (): Product => $updateProduct($product, $productData, $actorId));

        return new JsonResponse(['data' => $updatedProduct->toApiArray()]);
    }

    public function archive(string $product, Request $request, ArchiveProduct $archiveProduct): JsonResponse
    {
        $archivedProduct = $archiveProduct($product, $this->actorId($request));

        return new JsonResponse(['data' => $archivedProduct->toApiArray()]);
    }

    private function actorId(Request $request): ?string
    {
        $userId = $request->user()?->getAuthIdentifier();

        return $userId === null ? null : (string) $userId;
    }
}
