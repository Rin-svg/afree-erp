<?php

declare(strict_types=1);

namespace Afree\Reporting\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Un paiement reçu.
 * Interne à afree_reporting. Table en insertion seule, remplie par les listeners.
 */
final class FactPayment extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    public $timestamps = false;

    protected $table = 'reporting_fact_payments';

    protected $fillable = ['message_id', 'payment_id', 'invoice_id', 'customer_id', 'amount', 'currency', 'received_on', 'recorded_at'];

    protected $casts = ['amount' => 'decimal:2', 'recorded_at' => 'datetime'];
}
