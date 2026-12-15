<?php

declare(strict_types=1);

namespace Afree\Hr\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Événement public : le dossier d'un employé a changé.
 * Les autres modules s'abonnent à « hr.employee_updated.v1 ».
 */
final readonly class EmployeeUpdated implements IntegrationEvent
{
    /** @param list<string> $changedFields */
    public function __construct(
        public string $employeeId,
        public array $changedFields,
    ) {}

    public static function eventName(): string
    {
        return 'hr.employee_updated';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'employee_id' => $this->employeeId,
            'changed_fields' => $this->changedFields,
        ];
    }
}
