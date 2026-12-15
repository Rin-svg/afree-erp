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
 * @property string $description
 * @property int $duration_minutes
 * @property Carbon $recorded_at
 */
final class WorkLog extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreeservice_work_log';

    protected $fillable = [
        'intervention_id',
        'recorded_by_user_id',
        'description',
        'duration_minutes',
        'recorded_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'recorded_at' => 'immutable_datetime',
        ];
    }
}
