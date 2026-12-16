<?php

declare(strict_types=1);

namespace Afree\Sales\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Delivered quantity of one order line. Internal to afree_sales.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $delivery_id
 * @property string $order_line_id
 * @property string $quantity numeric(14,3) as a decimal string
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class DeliveryLine extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreesales_delivery_line';

    protected $fillable = ['delivery_id', 'order_line_id', 'quantity'];

    protected $casts = ['quantity' => 'decimal:3'];

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'delivery_id' => $this->delivery_id,
            'order_line_id' => $this->order_line_id,
            'quantity' => (string) $this->quantity,
        ];
    }
}
