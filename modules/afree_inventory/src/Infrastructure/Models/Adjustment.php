<?php

declare(strict_types=1);

namespace Afree\Inventory\Infrastructure\Models;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Afree\Inventory\Domain\AdjustmentStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Physical inventory of one warehouse. Internal to afree_inventory.
 *
 * @property string $id
 * @property string $warehouse_id
 * @property string|null $reason
 * @property AdjustmentStatus $status
 * @property Carbon|null $validated_at
 * @property string|null $validated_by
 * @property string|null $created_by
 * @property Carbon $created_at
 * @property Collection<int, AdjustmentLine> $lines
 */
final class Adjustment extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'inventory_adjustments';

    protected $fillable = ['warehouse_id', 'reason', 'status', 'validated_at', 'validated_by', 'created_by'];

    protected $casts = [
        'status' => AdjustmentStatus::class,
        'validated_at' => 'immutable_datetime',
    ];

    /** @return HasMany<AdjustmentLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(AdjustmentLine::class)->orderBy('position');
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'warehouse_id' => $this->warehouse_id,
            'reason' => $this->reason,
            'status' => $this->status->value,
            'validated_at' => $this->validated_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'lines' => $this->lines->map(static fn (AdjustmentLine $line): array => $line->toApiArray())->all(),
        ];
    }
}
