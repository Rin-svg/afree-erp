<?php

declare(strict_types=1);

namespace Afree\Catalog\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Price list: generic, or reserved to one customer (customer_id is a logical
 * reference to afree_partners, never a foreign key).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property string $currency
 * @property string|null $customer_id
 * @property string|null $valid_from date Y-m-d
 * @property string|null $valid_until date Y-m-d
 * @property bool $is_active
 * @property-read Collection<int, PriceListItem> $items
 */
final class PriceList extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'catalog_price_lists';

    protected $fillable = ['name', 'currency', 'customer_id', 'valid_from', 'valid_until', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /** @return HasMany<PriceListItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PriceListItem::class);
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'currency' => $this->currency,
            'customer_id' => $this->customer_id,
            'valid_from' => $this->valid_from,
            'valid_until' => $this->valid_until,
            'is_active' => $this->is_active,
            'items' => $this->relationLoaded('items')
                ? $this->items->map(static fn (PriceListItem $item): array => $item->toApiArray())->values()->all()
                : [],
        ];
    }
}
