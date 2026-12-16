<?php

declare(strict_types=1);

namespace Afree\Catalog\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One price of a price list, from a minimum quantity (quantity tier).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $price_list_id
 * @property string $product_id
 * @property string $minimum_quantity
 * @property string $unit_price
 * @property-read PriceList $priceList
 * @property-read Product $product
 */
final class PriceListItem extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'catalog_price_list_items';

    protected $fillable = ['price_list_id', 'product_id', 'minimum_quantity', 'unit_price'];

    protected $casts = [
        'minimum_quantity' => 'decimal:3',
        'unit_price' => 'decimal:2',
    ];

    /** @return BelongsTo<PriceList, $this> */
    public function priceList(): BelongsTo
    {
        return $this->belongsTo(PriceList::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'minimum_quantity' => (string) $this->minimum_quantity,
            'unit_price' => (string) $this->unit_price,
        ];
    }
}
