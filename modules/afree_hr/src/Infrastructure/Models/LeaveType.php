<?php

declare(strict_types=1);

namespace Afree\Hr\Infrastructure\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

final class LeaveType extends HrModel
{
    use SoftDeletes;

    protected $table = 'hr_leave_types';

    protected $casts = [
        'days_per_year' => 'float',
        'is_paid' => 'boolean',
        'requires_approval' => 'boolean',
    ];

    /** Un type avec 0 jour par an n'est pas décompté d'un solde (maladie, sans solde…). */
    public function isTracked(): bool
    {
        return $this->days_per_year > 0;
    }
}
