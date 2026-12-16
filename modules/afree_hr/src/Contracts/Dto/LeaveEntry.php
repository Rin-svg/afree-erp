<?php

declare(strict_types=1);

namespace Afree\Hr\Contracts\Dto;

final readonly class LeaveEntry
{
    public function __construct(
        public string $leaveRequestId,
        public string $employeeId,
        public string $leaveTypeCode,
        public string $startsOn,
        public string $endsOn,
        public float $days,
        public string $status,
    ) {}
}
