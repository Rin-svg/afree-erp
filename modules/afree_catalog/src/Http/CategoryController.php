<?php

declare(strict_types=1);

namespace Afree\Catalog\Http;

use Afree\Catalog\Application\Categories\ListCategories;
use Afree\Catalog\Application\Categories\SaveCategory;
use Afree\Catalog\Infrastructure\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CategoryController
{
    use MapsCatalogErrors;

    public function index(ListCategories $listCategories): JsonResponse
    {
        return new JsonResponse(['data' => array_map(
            static fn (array $treeItem): array => [...$treeItem['category']->toApiArray($treeItem['path']), 'depth' => $treeItem['depth']],
            $listCategories(),
        )]);
    }

    public function store(Request $request, SaveCategory $saveCategory): JsonResponse
    {
        /** @var array{name: string, parent_id?: string|null} $categoryData */
        $categoryData = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'parent_id' => ['sometimes', 'nullable', 'uuid'],
        ]);

        $category = $this->mapCatalogErrors(static fn (): Category => $saveCategory(null, $categoryData['name'], $categoryData['parent_id'] ?? null));

        return new JsonResponse(['data' => $category->toApiArray()], 201);
    }

    public function update(string $category, Request $request, SaveCategory $saveCategory): JsonResponse
    {
        /** @var array{name: string, parent_id?: string|null} $categoryData */
        $categoryData = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'parent_id' => ['sometimes', 'nullable', 'uuid'],
        ]);

        $savedCategory = $this->mapCatalogErrors(static fn (): Category => $saveCategory($category, $categoryData['name'], $categoryData['parent_id'] ?? null));

        return new JsonResponse(['data' => $savedCategory->toApiArray()]);
    }
}
