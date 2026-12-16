<?php

declare(strict_types=1);

namespace Afree\Org\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $user_id
 * @property string|null $site_id
 * @property string|null $department_id
 * @property string|null $job_title
 * @property string $status
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class AccountAssignment extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'org_account_assignments';

    protected $fillable = [
        'user_id',
        'site_id',
        'department_id',
        'job_title',
        'status',
    ];

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'site_id' => $this->site_id,
            'department_id' => $this->department_id,
            'job_title' => $this->job_title,
            'status' => $this->status,
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
