<?php

declare(strict_types=1);

namespace Afree\Billing\Infrastructure;

use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Invoice snapshot sourced from a sales order or a received supplier order.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $number
 * @property string $source_type
 * @property string $source_order_id
 * @property string $counterparty_id
 * @property string $counterparty_name
 * @property string $status
 * @property string $quantity_basis
 * @property string $currency
 * @property string $subtotal
 * @property string $tax_total
 * @property string $total
 * @property Carbon|null $issued_on
 * @property Carbon $due_on
 * @property Carbon|null $validated_at
 * @property Carbon|null $paid_at
 */
final class BillingInvoice extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreebilling_invoice';

    protected $fillable = [
        'number', 'source_type', 'source_order_id', 'counterparty_id', 'counterparty_name',
        'status', 'quantity_basis', 'currency', 'subtotal', 'tax_total', 'total', 'issued_on',
        'due_on', 'notes', 'validated_at', 'paid_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'total' => 'decimal:2',
        'issued_on' => 'date',
        'due_on' => 'date',
        'validated_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function money(): Money
    {
        return Money::of((string) $this->total, $this->currency);
    }
}
