<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\Categories;

use Afree\Catalog\Infrastructure\Category;

/**
 * Returns the category tree flattened in display order, each with its full
 * path ("Alimentation / Céréales") and its depth for indentation.
 */
final class ListCategories
{
    /** @return list<array{category: Category, path: string, depth: int}> */
    public function __invoke(): array
    {
        $allCategories = Category::query()->orderBy('name')->get();
        $childrenByParentId = $allCategories->groupBy(static fn (Category $category): string => $category->parent_id ?? '');

        $flattenedTree = [];
        $addChildren = static function (string $parentId, string $parentPath, int $depth) use (&$addChildren, &$flattenedTree, $childrenByParentId): void {
            foreach ($childrenByParentId->get($parentId, collect()) as $category) {
                $path = $parentPath === '' ? $category->name : $parentPath.' / '.$category->name;
                $flattenedTree[] = ['category' => $category, 'path' => $path, 'depth' => $depth];
                $addChildren($category->id, $path, $depth + 1);
            }
        };
        $addChildren('', '', 0);

        return $flattenedTree;
    }
}
