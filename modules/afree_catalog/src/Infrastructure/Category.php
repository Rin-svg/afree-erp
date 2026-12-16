<?php

declare(strict_types=1);

namespace Afree\Catalog\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Hierarchical product category. Internal to afree_catalog.
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $parent_id
 * @property string $name
 */
final class Category extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'catalog_categories';

    protected $fillable = ['parent_id', 'name'];

    /** @return array<string, mixed> */
    public function toApiArray(?string $path = null): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'name' => $this->name,
            'path' => $path ?? $this->name,
        ];
    }
}
