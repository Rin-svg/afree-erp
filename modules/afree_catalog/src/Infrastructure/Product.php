<?php

declare(strict_types=1);

namespace Afree\Catalog\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Afree\Catalog\Contracts\Dto\ProductSummary;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Product or service of the catalogue. Internal to afree_catalog: other
 * modules read it through the public ProductQuery contract.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $sku
 * @property string $name
 * @property string|null $description
 * @property string $type
 * @property string $status
 * @property string|null $category_id
 * @property string $unit_id
 * @property string $tax_rate_id
 * @property string $sale_price
 * @property string $cost_price
 * @property string $currency
 * @property string|null $barcode
 * @property string|null $parent_product_id
 * @property array<string, string>|null $characteristics
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Category|null $category
 * @property-read Unit $unit
 * @property-read TaxRate $taxRate
 */
final class Product extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'catalog_products';

    protected $fillable = [
        'sku', 'name', 'description', 'type', 'status', 'category_id', 'unit_id', 'tax_rate_id',
        'sale_price', 'cost_price', 'currency', 'barcode', 'parent_product_id', 'characteristics',
    ];

    protected $casts = [
        'sale_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'characteristics' => 'array',
    ];

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Unit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /** @return BelongsTo<TaxRate, $this> */
    public function taxRate(): BelongsTo
    {
        return $this->belongsTo(TaxRate::class);
    }

    public function toSummary(): ProductSummary
    {
        return new ProductSummary(
            id: $this->id,
            sku: $this->sku,
            name: $this->name,
            type: $this->type,
            status: $this->status,
            categoryId: $this->category_id,
            unitId: $this->unit_id,
            taxRateId: $this->tax_rate_id,
            salePrice: (string) $this->sale_price,
            costPrice: (string) $this->cost_price,
            currency: $this->currency,
        );
    }

    /** @return array<string, string> */
    public function characteristicList(): array
    {
        return $this->characteristics ?? [];
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'description' => $this->description,
            'type' => $this->type,
            'status' => $this->status,
            'category_id' => $this->category_id,
            'unit_id' => $this->unit_id,
            'tax_rate_id' => $this->tax_rate_id,
            'sale_price' => (string) $this->sale_price,
            'cost_price' => (string) $this->cost_price,
            'currency' => $this->currency,
            'barcode' => $this->barcode,
            'parent_product_id' => $this->parent_product_id,
            'characteristics' => $this->characteristicList(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
