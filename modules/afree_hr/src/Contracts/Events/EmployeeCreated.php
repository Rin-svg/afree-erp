<?php

declare(strict_types=1);

namespace Afree\Hr\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Événement public : un employé a été embauché (le module reporting l'utilise pour l'effectif).
 * Les autres modules s'abonnent à « hr.employee_created.v1 ».
 */
final readonly class EmployeeCreated implements IntegrationEvent
{
    public function __construct(
        public string $employeeId,
        public string $matricule,
        public string $fullName,
        public ?string $jobTitle,
        public ?string $department,
        public string $hiredOn,
        public string $contractType,
    ) {}

    public static function eventName(): string
    {
        return 'hr.employee_created';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'employee_id' => $this->employeeId,
            'matricule' => $this->matricule,
            'full_name' => $this->fullName,
            'job_title' => $this->jobTitle,
            'department' => $this->department,
            'hired_on' => $this->hiredOn,
            'contract_type' => $this->contractType,
        ];
    }
}
