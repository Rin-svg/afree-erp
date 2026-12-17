<?php

declare(strict_types=1);

namespace Afree\Hr\Infrastructure;

use Afree\Base\Contracts\Organizations\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Enfant rattaché au dossier d'un employé.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $employee_id
 * @property string $first_name
 * @property string|null $last_name
 * @property string|null $birth_date
 * @property string|null $gender
 * @property string|null $notes
 */
final class EmployeeChild extends Model
{
    use BelongsToOrganization;
    use HasUuids;

    protected $table = 'hr_employee_children';

    protected $fillable = ['employee_id', 'first_name', 'last_name', 'birth_date', 'gender', 'notes'];

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.($this->last_name ?? ''));
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'birth_date' => $this->birth_date === null ? null : Employee::day($this->birth_date),
            'gender' => $this->gender,
            'notes' => $this->notes,
        ];
    }
}
