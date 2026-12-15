<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Leaves;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Hr\Infrastructure\LeaveType;
use Illuminate\Database\ConnectionInterface;

/** Crée ou modifie un type de congé et journalise le changement. */
final class ManageLeaveTypes
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
        private readonly LeaveTypeCatalog $catalog,
    ) {}

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): LeaveType
    {
        return $this->database->transaction(function () use ($attributes): LeaveType {
            $attributes['code'] = self::normalizeCode((string) $attributes['code']);
            $this->catalog->ensureCodeAvailable($attributes['code']);

            $leaveType = LeaveType::query()->create($attributes);

            $this->audit->record('hr.leave_type.created', 'hr_leave_type', $leaveType->id, [
                'after' => $leaveType->only(['code', 'name', 'is_paid', 'annual_allowance', 'is_active']),
            ]);

            return $leaveType->refresh();
        });
    }

    /** @param array<string, mixed> $attributes */
    public function update(string $leaveTypeId, array $attributes): LeaveType
    {
        return $this->database->transaction(function () use ($leaveTypeId, $attributes): LeaveType {
            $leaveType = $this->catalog->find($leaveTypeId);

            if (isset($attributes['code'])) {
                $attributes['code'] = self::normalizeCode((string) $attributes['code']);
                $this->catalog->ensureCodeAvailable($attributes['code'], $leaveType->id);
            }

            $before = $leaveType->only(array_keys($attributes));
            $leaveType->fill($attributes)->save();

            $this->audit->record('hr.leave_type.updated', 'hr_leave_type', $leaveType->id, [
                'before' => $before,
                'after' => $leaveType->only(array_keys($attributes)),
            ]);

            return $leaveType;
        });
    }

    private static function normalizeCode(string $code): string
    {
        return strtolower(trim($code));
    }
}
