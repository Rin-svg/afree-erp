<?php

declare(strict_types=1);

namespace Afree\Hr\Infrastructure\Models;

use Afree\Hr\Domain\Enums\ContractStatus;
use Afree\Hr\Domain\Enums\ContractType;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Contract extends HrModel
{
    protected $table = 'hr_contracts';

    protected $hidden = ['base_salary'];

    protected $casts = [
        'base_salary' => 'encrypted',
        'starts_on' => 'date:Y-m-d',
        'ends_on' => 'date:Y-m-d',
        'type' => ContractType::class,
        'status' => ContractStatus::class,
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
