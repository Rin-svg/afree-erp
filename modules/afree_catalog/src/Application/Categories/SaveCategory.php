<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\Categories;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Catalog\Domain\CatalogInvalid;
use Afree\Catalog\Infrastructure\Category;
use Illuminate\Database\ConnectionInterface;

/**
 * Creates a category, or renames / moves an existing one. A category can
 * never be moved under itself or under one of its own sub-categories.
 */
final class SaveCategory
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $auditTrail,
    ) {}

    public function __invoke(?string $categoryId, string $name, ?string $parentId): Category
    {
        return $this->database->transaction(function () use ($categoryId, $name, $parentId): Category {
            $name = trim($name);
            $category = $categoryId === null ? new Category : Category::query()->find($categoryId);

            if (! $category instanceof Category) {
                throw CatalogInvalid::unknownCategory();
            }

            if ($parentId !== null) {
                $this->ensureParentIsValid($category, $parentId);
            }

            $siblingWithSameName = Category::query()
                ->where('parent_id', $parentId)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->when($category->exists, static fn ($siblingQuery) => $siblingQuery->whereKeyNot($category->id))
                ->exists();

            if ($siblingWithSameName) {
                throw CatalogInvalid::duplicateCategory($name);
            }

            $category->fill(['name' => $name, 'parent_id' => $parentId])->save();

            $this->auditTrail->record('catalog.category.saved', 'catalog_categories', $category->id, [
                'after' => $category->only(['name', 'parent_id']),
            ]);

            return $category;
        });
    }

    private function ensureParentIsValid(Category $category, string $parentId): void
    {
        $ancestor = Category::query()->find($parentId);

        if (! $ancestor instanceof Category) {
            throw CatalogInvalid::unknownCategory();
        }

        while ($ancestor instanceof Category) {
            if ($category->exists && $ancestor->id === $category->id) {
                throw CatalogInvalid::categoryCycle();
            }

            $ancestor = $ancestor->parent_id === null ? null : Category::query()->find($ancestor->parent_id);
        }
    }
}
