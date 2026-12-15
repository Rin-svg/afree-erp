<?php

declare(strict_types=1);

namespace Afree\Catalog\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Percentage discount on one product or on a whole category, between two
 * dates (both included).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property string|null $product_id
 * @property string|null $category_id
 * @property string $discount_percent
 * @property string $starts_on date Y-m-d
 * @property string $ends_on date Y-m-d
 * @property bool $is_active
 */
final class Promotion extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'catalog_promotions';

    protected $fillable = ['name', 'product_id', 'category_id', 'discount_percent', 'starts_on', 'ends_on', 'is_active'];

    protected $casts = [
        'discount_percent' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'product_id' => $this->product_id,
            'category_id' => $this->category_id,
            'discount_percent' => (string) $this->discount_percent,
            'starts_on' => $this->starts_on,
            'ends_on' => $this->ends_on,
            'is_active' => $this->is_active,
        ];
    }
}
