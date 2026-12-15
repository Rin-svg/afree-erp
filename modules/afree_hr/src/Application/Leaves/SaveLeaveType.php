<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Leaves;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Hr\Infrastructure\LeaveType;
use Illuminate\Database\ConnectionInterface;

/** Crée ou modifie un type de congé (le code est unique dans l'organisation). */
final class SaveLeaveType
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
        private readonly LeaveTypeLookup $leaveTypes,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function create(array $data): LeaveType
    {
        return $this->database->transaction(function () use ($data): LeaveType {
            $data['code'] = strtolower(trim((string) $data['code']));
            $this->leaveTypes->assertCodeFree($data['code']);

            $leaveType = LeaveType::query()->create($data);
            $this->audit->record('hr.leave_type.created', 'hr_leave_type', $leaveType->id, [
                'after' => $leaveType->only(['code', 'name', 'is_paid', 'annual_allowance', 'is_active']),
            ]);

            return $leaveType->refresh();
        });
    }

    /** @param array<string, mixed> $data validated input (partial) */
    public function update(string $leaveTypeId, array $data): LeaveType
    {
        return $this->database->transaction(function () use ($leaveTypeId, $data): LeaveType {
            $leaveType = $this->leaveTypes->get($leaveTypeId);

            if (isset($data['code'])) {
                $data['code'] = strtolower(trim((string) $data['code']));
                $this->leaveTypes->assertCodeFree($data['code'], $leaveType->id);
            }

            $before = $leaveType->only(array_keys($data));
            $leaveType->fill($data)->save();
            $this->audit->record('hr.leave_type.updated', 'hr_leave_type', $leaveType->id, [
                'before' => $before,
                'after' => $leaveType->only(array_keys($data)),
            ]);

            return $leaveType;
        });
    }
}
