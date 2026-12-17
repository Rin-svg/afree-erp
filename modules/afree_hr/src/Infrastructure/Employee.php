<?php

declare(strict_types=1);

namespace Afree\Hr\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Afree\Hr\Domain\EmployeeStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Dossier d'un employé. Interne au module : les autres modules reçoivent
 * les événements hr.employee_* au lieu de lire cette table.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $matricule
 * @property string $first_name
 * @property string $last_name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $job_title
 * @property string|null $department
 * @property string|null $department_id
 * @property string $hire_date
 * @property string $contract_type
 * @property string $status
 * @property string|null $termination_date
 * @property string|null $termination_reason
 * @property string|null $user_id
 * @property string|null $birth_date
 * @property string|null $birth_place
 * @property string|null $gender
 * @property string|null $nationality
 * @property string|null $address
 * @property string|null $city
 * @property string|null $country
 * @property string|null $marital_status
 * @property string|null $spouse_name
 * @property string|null $spouse_phone
 * @property string|null $blood_group
 * @property string|null $allergies
 * @property string|null $chronic_conditions
 * @property string|null $disability
 * @property string|null $medical_notes
 * @property string|null $emergency_contact_name
 * @property string|null $emergency_contact_phone
 * @property string|null $emergency_contact_relation
 * @property string|null $health_insurance_number
 * @property string|null $last_medical_checkup_date
 * @property string|null $doctor_name
 * @property string|null $doctor_phone
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class Employee extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    /** Champs qu'on peut modifier sur un dossier actif. */
    public const array EDITABLE = [
        'matricule', 'first_name', 'last_name', 'email', 'phone', 'job_title',
        'department', 'department_id', 'hire_date', 'contract_type', 'user_id',
        'birth_date', 'birth_place', 'gender', 'nationality', 'address', 'city', 'country',
        'marital_status', 'spouse_name', 'spouse_phone',
        'blood_group', 'allergies', 'chronic_conditions', 'disability', 'medical_notes',
        'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relation',
        'health_insurance_number', 'last_medical_checkup_date', 'doctor_name', 'doctor_phone',
    ];

    protected $table = 'hr_employees';

    protected $fillable = [
        'matricule', 'first_name', 'last_name', 'email', 'phone', 'job_title',
        'department', 'department_id', 'hire_date', 'contract_type', 'status',
        'termination_date', 'termination_reason', 'user_id',
        'birth_date', 'birth_place', 'gender', 'nationality', 'address', 'city', 'country',
        'marital_status', 'spouse_name', 'spouse_phone',
        'blood_group', 'allergies', 'chronic_conditions', 'disability', 'medical_notes',
        'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relation',
        'health_insurance_number', 'last_medical_checkup_date', 'doctor_name', 'doctor_phone',
    ];

    public function isActive(): bool
    {
        return $this->status === EmployeeStatus::Active->value;
    }

    public function fullName(): string
    {
        return $this->first_name.' '.$this->last_name;
    }

    /** @return HasMany<EmployeeChild, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(EmployeeChild::class, 'employee_id')
            ->orderBy('birth_date')
            ->orderBy('first_name')
            ->orderBy('id');
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'matricule' => $this->matricule,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'job_title' => $this->job_title,
            'department' => $this->department,
            'department_id' => $this->department_id,
            'hire_date' => self::day($this->hire_date),
            'contract_type' => $this->contract_type,
            'status' => $this->status,
            'termination_date' => self::dayOrNull($this->termination_date),
            'termination_reason' => $this->termination_reason,
            'user_id' => $this->user_id,
            'birth_date' => self::dayOrNull($this->birth_date),
            'birth_place' => $this->birth_place,
            'gender' => $this->gender,
            'nationality' => $this->nationality,
            'address' => $this->address,
            'city' => $this->city,
            'country' => $this->country,
            'marital_status' => $this->marital_status,
            'spouse_name' => $this->spouse_name,
            'spouse_phone' => $this->spouse_phone,
            'blood_group' => $this->blood_group,
            'allergies' => $this->allergies,
            'chronic_conditions' => $this->chronic_conditions,
            'disability' => $this->disability,
            'medical_notes' => $this->medical_notes,
            'emergency_contact_name' => $this->emergency_contact_name,
            'emergency_contact_phone' => $this->emergency_contact_phone,
            'emergency_contact_relation' => $this->emergency_contact_relation,
            'health_insurance_number' => $this->health_insurance_number,
            'last_medical_checkup_date' => self::dayOrNull($this->last_medical_checkup_date),
            'doctor_name' => $this->doctor_name,
            'doctor_phone' => $this->doctor_phone,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }

    /** Les dates restent du texte AAAA-MM-JJ, quel que soit le moteur de base. */
    public static function day(string $value): string
    {
        return substr($value, 0, 10);
    }

    public static function dayOrNull(?string $value): ?string
    {
        return $value === null ? null : self::day($value);
    }
}
