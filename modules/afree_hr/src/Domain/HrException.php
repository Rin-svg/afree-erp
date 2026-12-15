<?php

declare(strict_types=1);

namespace Afree\Hr\Domain;

use Illuminate\Http\JsonResponse;

/** Erreur métier du module RH, rendue en application/problem+json (RFC 9457). */
final class HrException extends \DomainException
{
    private function __construct(
        private readonly string $errorCode,
        string $message,
        private readonly int $httpStatus,
    ) {
        parent::__construct($message);
    }

    public static function insufficientLeaveBalance(float $available, float $requested): self
    {
        return new self('hr.insufficient_leave_balance',
            __('hr::errors.insufficient_leave_balance', ['available' => $available, 'requested' => $requested]), 409);
    }

    public static function leaveOverlap(): self
    {
        return new self('hr.leave_overlap', __('hr::errors.leave_overlap'), 409);
    }

    public static function invalidLeaveTransition(): self
    {
        return new self('hr.invalid_leave_transition', __('hr::errors.invalid_leave_transition'), 409);
    }

    public static function cannotApproveOwnLeave(): self
    {
        return new self('hr.cannot_approve_own_leave', __('hr::errors.cannot_approve_own_leave'), 403);
    }

    public static function notTeamManager(): self
    {
        return new self('hr.not_team_manager', __('hr::errors.not_team_manager'), 403);
    }

    public static function alreadyCheckedIn(): self
    {
        return new self('hr.already_checked_in', __('hr::errors.already_checked_in'), 409);
    }

    public static function notCheckedIn(): self
    {
        return new self('hr.not_checked_in', __('hr::errors.not_checked_in'), 409);
    }

    public static function alreadyTerminated(): self
    {
        return new self('hr.employee_already_terminated', __('hr::errors.already_terminated'), 409);
    }

    public static function noEmployeeProfile(): self
    {
        return new self('hr.no_employee_profile', __('hr::errors.no_employee_profile'), 404);
    }

    public static function invalidPeriod(): self
    {
        return new self('hr.invalid_period', __('hr::errors.invalid_period'), 422);
    }

    public static function crossYearLeave(): self
    {
        return new self('hr.cross_year_leave', __('hr::errors.cross_year_leave'), 422);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public function status(): int
    {
        return $this->httpStatus;
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'type' => 'https://afree-erp.dev/errors/' . str_replace(['.', '_'], '-', $this->errorCode),
            'title' => $this->getMessage(),
            'status' => $this->httpStatus,
            'detail' => $this->getMessage(),
            'code' => $this->errorCode,
            'correlation_id' => request()->header('X-Correlation-Id'),
        ], $this->httpStatus, ['Content-Type' => 'application/problem+json']);
    }
}
