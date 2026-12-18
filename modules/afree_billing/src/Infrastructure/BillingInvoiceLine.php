<?php

declare(strict_types=1);

namespace Afree\Billing\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $invoice_id
 * @property string $source_line_id
 * @property string|null $product_id
 * @property string $description
 * @property string $quantity
 * @property string $unit_price
 * @property string $tax_rate
 * @property string $subtotal
 * @property string $tax_total
 * @property string $total
 */
final class BillingInvoiceLine extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreebilling_invoice_line';

    protected $fillable = [
        'invoice_id', 'source_line_id', 'product_id', 'description', 'quantity',
        'unit_price', 'tax_rate', 'subtotal', 'tax_total', 'total',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'tax_rate' => 'decimal:4',
        'subtotal' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'total' => 'decimal:2',
    ];
}
