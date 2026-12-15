<?php

declare(strict_types=1);

namespace Afree\Hr\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Afree\Hr\Domain\EmployeeStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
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
    ];

    protected $table = 'hr_employees';

    protected $fillable = [
        'matricule', 'first_name', 'last_name', 'email', 'phone', 'job_title',
        'department', 'department_id', 'hire_date', 'contract_type', 'status',
        'termination_date', 'termination_reason', 'user_id',
    ];

    public function isActive(): bool
    {
        return $this->status === EmployeeStatus::Active->value;
    }

    public function fullName(): string
    {
        return $this->first_name.' '.$this->last_name;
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
            'termination_date' => $this->termination_date === null ? null : self::day($this->termination_date),
            'termination_reason' => $this->termination_reason,
            'user_id' => $this->user_id,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }

    /** Les dates restent du texte AAAA-MM-JJ, quel que soit le moteur de base. */
    public static function day(string $value): string
    {
        return substr($value, 0, 10);
    }
}
