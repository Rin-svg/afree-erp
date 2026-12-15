<?php

declare(strict_types=1);

namespace Afree\Hr\Infrastructure\Models;

use Afree\Hr\Domain\Enums\EmployeeStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Employee extends HrModel
{
    use SoftDeletes;

    protected $table = 'hr_employees';

    protected $hidden = ['national_id'];

    protected $casts = [
        'national_id' => 'encrypted',
        'birth_on' => 'date:Y-m-d',
        'hired_on' => 'date:Y-m-d',
        'terminated_on' => 'date:Y-m-d',
        'status' => EmployeeStatus::class,
    ];

    public function fullName(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public function jobPosition(): BelongsTo
    {
        return $this->belongsTo(JobPosition::class, 'job_position_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class, 'employee_id');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'employee_id');
    }
}
