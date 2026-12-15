<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Leaves;

use Afree\Hr\Domain\LeaveTypeInvalid;
use Afree\Hr\Domain\LeaveTypeNotFound;
use Afree\Hr\Infrastructure\LeaveType;

final class LeaveTypeLookup
{
    public function get(string $leaveTypeId): LeaveType
    {
        $leaveType = LeaveType::query()->find($leaveTypeId);

        if (! $leaveType instanceof LeaveType) {
            throw LeaveTypeNotFound::withId($leaveTypeId);
        }

        return $leaveType;
    }

    public function assertCodeFree(string $code, ?string $exceptId = null): void
    {
        $taken = LeaveType::query()
            ->where('code', $code)
            ->when($exceptId !== null, static fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();

        if ($taken) {
            throw LeaveTypeInvalid::codeTaken($code);
        }
    }
}
