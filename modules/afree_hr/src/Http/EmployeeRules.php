<?php

declare(strict_types=1);

namespace Afree\Hr\Http;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Hr\Domain\BloodType;
use Afree\Hr\Domain\ContractType;
use Afree\Hr\Domain\Gender;
use Afree\Hr\Domain\MaritalStatus;
use Afree\Org\Contracts\OrgStructureQuery;
use Closure;
use Illuminate\Validation\Rule;

/** Règles de validation communes à l'API et aux formulaires web des employés. */
final class EmployeeRules
{
    public function __construct(private readonly OrganizationContext $organization) {}

    /** @return array<string, list<mixed>> */
    public function forWrite(bool $required): array
    {
        $mandatory = $required ? ['required'] : ['sometimes', 'required'];
        $organizationId = $this->organization->require();

        return [
            'matricule' => [...$mandatory, 'string', 'max:32', 'regex:/^[A-Za-z0-9][A-Za-z0-9_\/-]*$/'],
            'first_name' => [...$mandatory, 'string', 'max:120'],
            'last_name' => [...$mandatory, 'string', 'max:120'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'job_title' => ['sometimes', 'nullable', 'string', 'max:120'],
            'department' => ['sometimes', 'nullable', 'string', 'max:120'],
            'department_id' => ['sometimes', 'nullable', 'string', 'max:64', $this->departmentRule()],
            'hire_date' => [...$mandatory, 'date_format:Y-m-d'],
            'contract_type' => [...$mandatory, 'string', Rule::in(ContractType::values())],
            'user_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('base_users', 'id')->where('organization_id', $organizationId)],

            // Informations personnelles
            'birth_date' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'birth_place' => ['sometimes', 'nullable', 'string', 'max:120'],
            'gender' => ['sometimes', 'nullable', 'string', Rule::in(Gender::values())],
            'nationality' => ['sometimes', 'nullable', 'string', 'max:80'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:120'],
            'country' => ['sometimes', 'nullable', 'string', 'max:80'],

            // Situation familiale
            'marital_status' => ['sometimes', 'nullable', 'string', Rule::in(MaritalStatus::values())],
            'spouse_name' => ['sometimes', 'nullable', 'string', 'max:160'],
            'spouse_phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'children' => ['sometimes', 'nullable', 'array', 'max:20'],
            'children.*.first_name' => ['required', 'string', 'max:120'],
            'children.*.last_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'children.*.birth_date' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'children.*.gender' => ['sometimes', 'nullable', 'string', Rule::in(Gender::values())],
            'children.*.notes' => ['sometimes', 'nullable', 'string', 'max:255'],

            // Santé
            'blood_group' => ['sometimes', 'nullable', 'string', Rule::in(BloodType::values())],
            'allergies' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'chronic_conditions' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'disability' => ['sometimes', 'nullable', 'string', 'max:255'],
            'medical_notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'emergency_contact_name' => ['sometimes', 'nullable', 'string', 'max:160'],
            'emergency_contact_phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'emergency_contact_relation' => ['sometimes', 'nullable', 'string', 'max:80'],
            'health_insurance_number' => ['sometimes', 'nullable', 'string', 'max:64'],
            'last_medical_checkup_date' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'doctor_name' => ['sometimes', 'nullable', 'string', 'max:160'],
            'doctor_phone' => ['sometimes', 'nullable', 'string', 'max:50'],
        ];
    }

    /** @return array<string, list<mixed>> */
    public function forChild(bool $required): array
    {
        $mandatory = $required ? ['required'] : ['sometimes', 'required'];

        return [
            'first_name' => [...$mandatory, 'string', 'max:120'],
            'last_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'birth_date' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'gender' => ['sometimes', 'nullable', 'string', Rule::in(Gender::values())],
            'notes' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    private function departmentRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || $value === '' || ! app()->bound(OrgStructureQuery::class)) {
                return;
            }

            if (! app()->make(OrgStructureQuery::class)->departmentExists($value)) {
                $fail(__('hr::errors.unknown_department'));
            }
        };
    }
}
