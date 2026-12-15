<?php

declare(strict_types=1);

namespace Afree\Catalog\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Une ligne de l'historique d'un produit. Interne à afree_catalog.
 * Table en insertion seule : une ligne n'est jamais modifiée ni supprimée.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $message_id
 * @property string $product_id
 * @property string $sku
 * @property string $action
 * @property list<array{field_name: string, old_value: ?string, new_value: ?string}> $field_changes
 * @property string|null $sale_price_after
 * @property string|null $currency
 * @property Carbon $occurred_at
 * @property string|null $actor_id
 * @property string|null $correlation_id
 */
final class ProductHistoryLine extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    public const string TABLE_NAME = 'catalog_product_history';

    public $timestamps = false;

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        'message_id', 'product_id', 'sku', 'action', 'field_changes',
        'sale_price_after', 'currency', 'occurred_at', 'actor_id', 'correlation_id',
    ];

    protected $casts = [
        'field_changes' => 'array',
        'sale_price_after' => 'decimal:2',
        'occurred_at' => 'datetime',
    ];
}
