<?php

declare(strict_types=1);

namespace Afree\Hr\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Événement public : un employé a quitté l'entreprise.
 * Les autres modules s'abonnent à « hr.employee_terminated.v1 ».
 */
final readonly class EmployeeTerminated implements IntegrationEvent
{
    public function __construct(
        public string $employeeId,
        public string $terminatedOn,
        public ?string $reason,
    ) {}

    public static function eventName(): string
    {
        return 'hr.employee_terminated';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'employee_id' => $this->employeeId,
            'terminated_on' => $this->terminatedOn,
            'reason' => $this->reason,
        ];
    }
}
