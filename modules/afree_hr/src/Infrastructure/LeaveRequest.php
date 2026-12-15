<?php

declare(strict_types=1);

namespace Afree\Hr\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $employee_id
 * @property string $leave_type_id
 * @property string $start_date
 * @property string $end_date
 * @property string $days
 * @property string|null $reason
 * @property string $status
 * @property string|null $requested_by
 * @property string|null $decided_by
 * @property Carbon|null $decided_at
 * @property string|null $decision_comment
 * @property Carbon $created_at
 * @property-read LeaveType $leaveType
 */
final class LeaveRequest extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'hr_leave_requests';

    protected $fillable = [
        'employee_id', 'leave_type_id', 'start_date', 'end_date', 'days', 'reason',
        'status', 'requested_by', 'decided_by', 'decided_at', 'decision_comment',
    ];

    protected $casts = [
        'days' => 'decimal:1',
        'decided_at' => 'datetime',
    ];

    /** @return BelongsTo<LeaveType, $this> */
    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'leave_type_id' => $this->leave_type_id,
            'leave_type' => $this->leaveType->code,
            'start_date' => Employee::day($this->start_date),
            'end_date' => Employee::day($this->end_date),
            'days' => $this->days,
            'reason' => $this->reason,
            'status' => $this->status,
            'decided_by' => $this->decided_by,
            'decided_at' => $this->decided_at?->toIso8601String(),
            'decision_comment' => $this->decision_comment,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
