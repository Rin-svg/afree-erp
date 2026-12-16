<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Ingestion;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Reporting\Infrastructure\FactEmployee;
use Illuminate\Support\Carbon;

final class HrFacts
{
    public function recordEmployeeCreated(EventEnvelope $event): void
    {
        $employee = PayloadReader::of($event);

        FactEmployee::query()->create([
            'message_id' => $event->messageId,
            'employee_id' => $employee->string('employee_id'),
            'department' => $employee->optionalString('department'),
            'hired_on' => $employee->date('hired_on'),
            'recorded_at' => Carbon::now(),
        ]);
    }
}
