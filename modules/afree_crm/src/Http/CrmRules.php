<?php

declare(strict_types=1);

namespace Afree\Crm\Http;

use Afree\Crm\Domain\ActivityType;
use Afree\Crm\Domain\LeadSource;
use Afree\Crm\Domain\LeadStatus;
use Afree\Crm\Domain\OpportunityStage;
use Illuminate\Validation\Rule;

/**
 * Input validation shared by the API and the web screens. Only the shape of
 * the data is checked here; business rules live in the use cases.
 */
final class CrmRules
{
    /** @return array<string, list<mixed>> */
    public static function lead(bool $required): array
    {
        return [
            'name' => $required ? ['required', 'string', 'max:255'] : ['sometimes', 'required', 'string', 'max:255'],
            'company_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'source' => ['sometimes', 'string', Rule::in(LeadSource::values())],
            'status' => ['sometimes', 'string', Rule::in(LeadStatus::openValues())],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'owner_user_id' => ['sometimes', 'nullable', 'uuid'],
        ];
    }

    /** @return array<string, list<mixed>> */
    public static function opportunity(bool $required): array
    {
        return [
            'title' => $required ? ['required', 'string', 'max:255'] : ['sometimes', 'required', 'string', 'max:255'],
            'lead_id' => ['sometimes', 'nullable', 'uuid'],
            'partner_id' => ['sometimes', 'nullable', 'uuid'],
            'stage' => ['sometimes', 'string', Rule::in(OpportunityStage::openValues())],
            'amount' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'currency' => ['sometimes', 'nullable', 'string', 'regex:/^[A-Za-z]{3}$/'],
            'probability' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100'],
            'expected_close_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'owner_user_id' => ['sometimes', 'nullable', 'uuid'],
        ];
    }

    /**
     * Fields of the opportunity opened while converting a lead.
     *
     * @return array<string, list<mixed>>
     */
    public static function conversion(): array
    {
        return [
            'partner_id' => ['required', 'uuid'],
            'opportunity' => ['sometimes', 'nullable', 'array'],
            'opportunity.title' => ['required_with:opportunity', 'string', 'max:255'],
            'opportunity.amount' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'opportunity.currency' => ['sometimes', 'nullable', 'string', 'regex:/^[A-Za-z]{3}$/'],
            'opportunity.stage' => ['sometimes', 'string', Rule::in(OpportunityStage::openValues())],
            'opportunity.expected_close_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ];
    }

    /** @return array<string, list<mixed>> */
    public static function activity(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(ActivityType::values())],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'due_at' => ['sometimes', 'nullable', 'date'],
            'completed' => ['sometimes', 'boolean'],
            'assigned_user_id' => ['sometimes', 'nullable', 'uuid'],
        ];
    }
}
