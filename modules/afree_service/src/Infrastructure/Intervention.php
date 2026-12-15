<?php

declare(strict_types=1);

namespace Afree\Service\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Afree\Service\Domain\InterventionStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A service job for a customer in the current organization.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $partner_id
 * @property string|null $technician_id
 * @property string $created_by_user_id
 * @property string $title
 * @property string|null $description
 * @property string|null $completion_summary
 * @property InterventionStatus $status
 * @property Carbon|null $scheduled_at
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property string|null $customer_approval_name
 * @property string|null $customer_approved_by_user_id
 * @property Carbon|null $customer_approved_at
 */
final class Intervention extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreeservice_intervention';

    protected $fillable = [
        'partner_id',
        'technician_id',
        'created_by_user_id',
        'title',
        'description',
        'completion_summary',
        'status',
        'scheduled_at',
        'started_at',
        'completed_at',
        'customer_approval_name',
        'customer_approved_by_user_id',
        'customer_approved_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => InterventionStatus::class,
            'scheduled_at' => 'immutable_datetime',
            'started_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'customer_approved_at' => 'immutable_datetime',
        ];
    }

    /** @return HasMany<WorkLog, $this> */
    public function workLogs(): HasMany
    {
        return $this->hasMany(WorkLog::class, 'intervention_id')->orderBy('recorded_at');
    }

    /** @return HasMany<Material, $this> */
    public function materials(): HasMany
    {
        return $this->hasMany(Material::class, 'intervention_id')->orderBy('recorded_at');
    }
}
