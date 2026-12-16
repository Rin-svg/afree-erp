<?php

declare(strict_types=1);

namespace Afree\Hr\Infrastructure\Models;

use Afree\Hr\Domain\Enums\LeaveStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class LeaveRequest extends HrModel
{
    protected $table = 'hr_leave_requests';

    protected $casts = [
        'starts_on' => 'date:Y-m-d',
        'ends_on' => 'date:Y-m-d',
        'days' => 'float',
        'status' => LeaveStatus::class,
        'decided_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id');
    }
}
