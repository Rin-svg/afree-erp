<?php

declare(strict_types=1);

namespace Afree\Hr\Contracts\Events;

use Afree\Base\Contracts\Events\DomainEvent;

final readonly class LeaveRequested implements DomainEvent
{
    public const VERSION = 1;

    public function __construct(
        public string $eventId,
        public \DateTimeImmutable $occurredAt,
        public string $organizationId,
        public string $correlationId,
        public string $leaveRequestId,
        public string $employeeId,
        public string $leaveTypeCode,
        public string $startsOn,
        public string $endsOn,
        public float $days,
    ) {}

    public function name(): string
    {
        return 'hr.leave.requested';
    }

    public function version(): int
    {
        return self::VERSION;
    }
}
