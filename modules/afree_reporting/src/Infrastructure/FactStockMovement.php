<?php

declare(strict_types=1);

namespace Afree\Reporting\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Un mouvement de stock (quantité signée : + entrée, - sortie).
 * Interne à afree_reporting. Table en insertion seule, remplie par les listeners.
 */
final class FactStockMovement extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    public $timestamps = false;

    protected $table = 'reporting_fact_stock_movements';

    protected $fillable = ['message_id', 'movement_id', 'product_id', 'product_name', 'warehouse_id', 'movement_type', 'quantity', 'unit_cost', 'currency', 'occurred_on', 'recorded_at'];

    protected $casts = ['quantity' => 'decimal:3', 'unit_cost' => 'decimal:2', 'recorded_at' => 'datetime'];
}
