<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Leaves;

use Afree\Hr\Domain\LeaveConflict;
use Afree\Hr\Domain\LeaveRequestNotFound;
use Afree\Hr\Domain\LeaveStatus;
use Afree\Hr\Infrastructure\LeaveRequest;

/** Retrouve une demande de congé de l'organisation courante. */
final class LeaveRequestFinder
{
    public function find(string $leaveRequestId): LeaveRequest
    {
        $leaveRequest = LeaveRequest::query()->with('leaveType')->find($leaveRequestId);

        if (! $leaveRequest instanceof LeaveRequest) {
            throw LeaveRequestNotFound::withId($leaveRequestId);
        }

        return $leaveRequest;
    }

    /** Verrouille la demande et vérifie qu'elle est encore en attente. */
    public function findPending(string $leaveRequestId): LeaveRequest
    {
        $leaveRequest = $this->find($leaveRequestId);
        LeaveRequest::query()->whereKey($leaveRequest->id)->lockForUpdate()->first();
        $leaveRequest->refresh();

        if ($leaveRequest->status !== LeaveStatus::Pending->value) {
            throw LeaveConflict::notPending($leaveRequest->status);
        }

        return $leaveRequest;
    }
}
