<?php

declare(strict_types=1);

namespace Afree\Hr\Infrastructure\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

final class JobPosition extends HrModel
{
    use SoftDeletes;

    protected $table = 'hr_job_positions';

    protected $casts = ['is_active' => 'boolean'];
}
