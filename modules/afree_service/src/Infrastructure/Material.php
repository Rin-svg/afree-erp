<?php

declare(strict_types=1);

namespace Afree\Service\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $intervention_id
 * @property string $recorded_by_user_id
 * @property string $label
 * @property string $quantity
 * @property string|null $unit
 * @property Carbon $recorded_at
 */
final class Material extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreeservice_material';

    protected $fillable = [
        'intervention_id',
        'recorded_by_user_id',
        'label',
        'quantity',
        'unit',
        'recorded_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'recorded_at' => 'immutable_datetime',
        ];
    }
}
