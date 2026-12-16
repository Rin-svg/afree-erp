<?php

declare(strict_types=1);

namespace Afree\Hr\Infrastructure\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class LeaveBalance extends HrModel
{
    protected $table = 'hr_leave_balances';

    protected $casts = ['allocated' => 'float', 'used' => 'float', 'year' => 'integer'];

    public function remaining(): float
    {
        return $this->allocated - $this->used;
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id');
    }
}
