<?php

declare(strict_types=1);

namespace Afree\Service\Domain;

use DomainException;

final class InterventionRuleViolation extends DomainException
{
    public function __construct(
        public readonly string $field,
        public readonly string $translationKey,
    ) {
        parent::__construct($translationKey);
    }

    public static function customerUnavailable(): self
    {
        return new self('partner_id', 'errors.customer_unavailable');
    }

    public static function technicianUnavailable(): self
    {
        return new self('technician_id', 'errors.technician_unavailable');
    }

    public static function invalidTransition(): self
    {
        return new self('status', 'errors.invalid_transition');
    }

    public static function missingWorkLog(): self
    {
        return new self('completion_summary', 'errors.missing_work_log');
    }

    public static function missingCompletionSummary(): self
    {
        return new self('completion_summary', 'errors.missing_completion_summary');
    }

    public static function emptyWorkDescription(): self
    {
        return new self('description', 'errors.empty_work_description');
    }

    public static function invalidDuration(): self
    {
        return new self('duration_minutes', 'errors.invalid_duration');
    }

    public static function invalidMaterial(): self
    {
        return new self('label', 'errors.invalid_material');
    }

    public static function missingApproverName(): self
    {
        return new self('customer_approval_name', 'errors.missing_approver_name');
    }

    public static function alreadyApproved(): self
    {
        return new self('customer_approval_name', 'errors.already_approved');
    }
}
