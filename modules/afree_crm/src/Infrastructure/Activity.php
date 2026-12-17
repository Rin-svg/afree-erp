<?php

declare(strict_types=1);

namespace Afree\Crm\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Call, e-mail, meeting, task or note recorded on a lead or an opportunity.
 * Internal to afree_crm.
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $lead_id
 * @property string|null $opportunity_id
 * @property string $type
 * @property string $subject
 * @property string|null $description
 * @property Carbon|null $due_at
 * @property Carbon|null $completed_at
 * @property string|null $assigned_user_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class Activity extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'afreecrm_activity';

    protected $fillable = ['lead_id', 'opportunity_id', 'type', 'subject', 'description', 'due_at', 'completed_at', 'assigned_user_id'];

    protected $casts = [
        'due_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function isOverdue(): bool
    {
        return $this->completed_at === null && $this->due_at !== null && $this->due_at->isPast();
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'lead_id' => $this->lead_id,
            'opportunity_id' => $this->opportunity_id,
            'type' => $this->type,
            'subject' => $this->subject,
            'description' => $this->description,
            'due_at' => $this->due_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'is_overdue' => $this->isOverdue(),
            'assigned_user_id' => $this->assigned_user_id,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
