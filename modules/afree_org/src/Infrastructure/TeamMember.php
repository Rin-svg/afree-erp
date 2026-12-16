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
 * @property string $team_id
 * @property string $user_id
 * @property string $role
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class TeamMember extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'org_team_members';

    protected $fillable = [
        'team_id',
        'user_id',
        'role',
    ];

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'team_id' => $this->team_id,
            'user_id' => $this->user_id,
            'role' => $this->role,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
