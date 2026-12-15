<?php

declare(strict_types=1);

namespace Afree\Purchase\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Goods receipt (bon de réception) recorded against a purchase order.
 * Internal to afree_purchase.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $order_id
 * @property string $number
 * @property Carbon $received_at
 * @property string|null $note
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class PurchaseReceipt extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreepurchase_receipt';

    protected $fillable = ['order_id', 'number', 'received_at', 'note'];

    protected $casts = [
        'received_at' => 'datetime',
    ];

    /** @return array<string, mixed> */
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
            $data['lines'] = PurchaseReceiptLine::query()
                ->where('receipt_id', $this->id)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get()
                ->map(static fn (PurchaseReceiptLine $line): array => $line->toApiArray())
                ->all();
        }

        return $data;
    }
}
