<?php

declare(strict_types=1);

namespace Afree\Reporting\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Une ligne de commande validée.
 * Interne à afree_reporting. Table en insertion seule, remplie par les listeners.
 */
final class FactSale extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    public $timestamps = false;

    protected $table = 'reporting_fact_sales';

    protected $fillable = ['message_id', 'line_no', 'order_id', 'order_number', 'customer_id', 'customer_name', 'product_id', 'product_name', 'quantity', 'amount_excl_tax', 'currency', 'occurred_on', 'recorded_at'];

    protected $casts = ['quantity' => 'decimal:3', 'amount_excl_tax' => 'decimal:2', 'recorded_at' => 'datetime'];
}
