<?php

declare(strict_types=1);

namespace Afree\Hr\Listeners;

use Afree\Base\Events\Idempotent;
use Illuminate\Support\Facades\Log;

/** Les départements sont lus à la demande via afree_org ; on garde seulement une trace. */
final class LogDepartmentCreated
{
    #[Idempotent]
    public function handle(object $event): void
    {
        Log::info('hr.department_created_seen', ['module' => 'afree_hr', 'department_id' => $event->departmentId ?? null]);
    }
}
