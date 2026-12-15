<?php

declare(strict_types=1);

namespace Afree\Purchase\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Quantity received for one order line in a receipt. Internal to afree_purchase.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $receipt_id
 * @property string $order_line_id
 * @property string $quantity numeric(14,3) as a decimal string
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class PurchaseReceiptLine extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreepurchase_receipt_line';

    protected $fillable = ['receipt_id', 'order_line_id', 'quantity'];

    protected $casts = [
        'quantity' => 'decimal:3',
    ];

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'receipt_id' => $this->receipt_id,
            'order_line_id' => $this->order_line_id,
            'quantity' => $this->quantity,
        ];
    }
}
