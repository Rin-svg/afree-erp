<?php

declare(strict_types=1);

namespace Afree\Inventory\Infrastructure\Models;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Suivi de stock d'un produit : actif tant que stopped_at est vide.
 * Arrêter le suivi ne supprime aucun niveau de stock ni aucun mouvement.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $product_id
 * @property Carbon|null $stopped_at
 * @property string|null $stop_reason
 */
final class StockTracking extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'inventory_stock_trackings';

    protected $fillable = ['product_id', 'stopped_at', 'stop_reason'];

    protected $casts = ['stopped_at' => 'datetime'];
}
