<?php

declare(strict_types=1);

namespace Afree\Hr\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Événement public : une demande de congé a été validée.
 * Les autres modules s'abonnent à « hr.leave_approved.v1 ».
 */
final readonly class LeaveApproved implements IntegrationEvent
{
    public function __construct(
        public string $leaveRequestId,
        public string $employeeId,
        public string $leaveType,
        public string $startDate,
        public string $endDate,
        public string $days,
    ) {}

    public static function eventName(): string
    {
        return 'hr.leave_approved';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'leave_request_id' => $this->leaveRequestId,
            'employee_id' => $this->employeeId,
            'leave_type' => $this->leaveType,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'days' => $this->days,
        ];
    }
}
