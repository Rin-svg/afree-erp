<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Leaves;

use Afree\Hr\Domain\LeaveTypeInvalid;
use Afree\Hr\Domain\LeaveTypeNotFound;
use Afree\Hr\Infrastructure\LeaveType;

/** Accès contrôlé aux types de congé de l'organisation courante. */
final class LeaveTypeCatalog
{
    public function find(string $leaveTypeId): LeaveType
    {
        $leaveType = LeaveType::query()->find($leaveTypeId);

        if (! $leaveType instanceof LeaveType) {
            throw LeaveTypeNotFound::withId($leaveTypeId);
        }

        return $leaveType;
    }

    /** Le code d'un type de congé est unique dans l'organisation. */
    public function ensureCodeAvailable(string $code, ?string $exceptId = null): void
    {
        $query = LeaveType::query()->where('code', $code);

        if ($exceptId !== null) {
            $query->whereKeyNot($exceptId);
        }

        if ($query->exists()) {
            throw LeaveTypeInvalid::codeTaken($code);
        }
    }
}
