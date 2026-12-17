<?php

declare(strict_types=1);

namespace Afree\Inventory\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Afree\Inventory\Domain\Reservations\ReservationStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Réservation d'une ligne de commande sur un entrepôt et un produit.
 * Interne au module afree_inventory.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $sales_order_id
 * @property string|null $sales_order_line_id
 * @property string $product_id
 * @property string $warehouse_id
 * @property string $quantity
 * @property ReservationStatus $status
 * @property string|null $refusal_reason
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $released_at
 * @property Carbon|null $delivered_at
 * @property Carbon $created_at
 */
final class Reservation extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'inventory_reservations';

    protected $fillable = [
        'sales_order_id',
        'sales_order_line_id',
        'product_id',
        'warehouse_id',
        'quantity',
        'status',
        'refusal_reason',
        'confirmed_at',
        'released_at',
        'delivered_at',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'status' => ReservationStatus::class,
        'confirmed_at' => 'datetime',
        'released_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'sales_order_id' => $this->sales_order_id,
            'sales_order_line_id' => $this->sales_order_line_id,
            'product_id' => $this->product_id,
            'warehouse_id' => $this->warehouse_id,
            'quantity' => (string) $this->quantity,
            'status' => $this->status->value,
            'refusal_reason' => $this->refusal_reason,
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'released_at' => $this->released_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }

    /** Date courte pour l'écran web. */
    public function createdLabel(): string
    {
        return $this->created_at->format('d/m/Y H:i');
    }

    /** Référence courte lisible d'un UUID (8 premiers caractères). */
    public static function shortenId(string $value): string
    {
        return substr($value, 0, 8);
    }
}
