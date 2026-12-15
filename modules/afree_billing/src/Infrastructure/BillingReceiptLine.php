<?php

declare(strict_types=1);

namespace Afree\Billing\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

final class BillingReceiptLine extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreebilling_receipt_line';

    protected $fillable = ['receipt_id', 'order_line_id', 'quantity'];

    protected $casts = [
        'quantity' => 'decimal:3',
    ];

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
