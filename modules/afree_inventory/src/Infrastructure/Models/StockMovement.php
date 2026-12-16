<?php

declare(strict_types=1);

namespace Afree\Inventory\Infrastructure\Models;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Interne au module. Table en ajout seul : jamais de update/delete.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $product_id
 * @property string $warehouse_id
 * @property string $type
 * @property string $quantity_delta
 * @property string|null $source_type
 * @property string|null $source_id
 * @property Carbon $created_at
 * @property string|null $created_by
 */
final class StockMovement extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'inventory_movements';

    protected $guarded = [];
}
