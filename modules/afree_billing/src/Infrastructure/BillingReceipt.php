<?php

declare(strict_types=1);

namespace Afree\Billing\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

final class BillingReceipt extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreebilling_receipt';

    protected $fillable = ['order_id', 'number', 'received_at', 'note'];

    protected $casts = [
        'received_at' => 'datetime',
    ];

    public function toApiArray(bool $withLines = false): array
    {
        $data = [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'number' => $this->number,
            'received_at' => $this->received_at->toIso8601String(),
            'note' => $this->note,
            'created_at' => $this->created_at->toIso8601String(),
        ];

        if ($withLines) {
            $data['lines'] = BillingReceiptLine::query()
                ->where('receipt_id', $this->id)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get()
                ->map(static fn (BillingReceiptLine $line): array => $line->toApiArray())
                ->all();
        }

        return $data;
    }
}
