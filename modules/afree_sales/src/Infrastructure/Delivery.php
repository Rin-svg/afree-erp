<?php

declare(strict_types=1);

namespace Afree\Sales\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Delivery note (bon de livraison) of a sales order. Internal to afree_sales.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $order_id
 * @property string $number
 * @property Carbon $delivered_at
 * @property string|null $note
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class Delivery extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreesales_delivery';

    protected $fillable = ['order_id', 'number', 'delivered_at', 'note'];

    protected $casts = ['delivered_at' => 'datetime'];

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'number' => $this->number,
            'delivered_at' => $this->delivered_at->toIso8601String(),
            'note' => $this->note,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
