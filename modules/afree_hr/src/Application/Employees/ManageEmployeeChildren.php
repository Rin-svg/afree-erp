<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Employees;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Hr\Domain\EmployeeChildNotFound;
use Afree\Hr\Infrastructure\Employee;
use Afree\Hr\Infrastructure\EmployeeChild;
use Illuminate\Database\ConnectionInterface;

/** Ajoute, modifie, retire ou remplace les enfants d'un dossier employé. */
final class ManageEmployeeChildren
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
        private readonly EmployeeLookup $employees,
    ) {}

    /** @param list<array<string, mixed>> $children */
    public function replace(Employee $employee, array $children): bool
    {
        $normalized = [];
        foreach ($children as $child) {
            if (is_array($child)) {
                $normalized[] = self::normalize($child);
            }
        }

        $existing = $employee->children()->get()
            ->map(static fn (EmployeeChild $child): array => [
                'first_name' => $child->first_name,
                'last_name' => $child->last_name,
                'birth_date' => Employee::dayOrNull($child->birth_date),
                'gender' => $child->gender,
                'notes' => $child->notes,
            ])
            ->all();

        if ($existing === $normalized) {
            return false;
        }

        $employee->children()->delete();
        foreach ($normalized as $child) {
            EmployeeChild::query()->create([
                'employee_id' => $employee->id,
                ...$child,
            ]);
        }

        return true;
    }

    /** @param array<string, mixed> $data */
    public function add(string $employeeId, array $data): EmployeeChild
    {
        return $this->database->transaction(function () use ($employeeId, $data): EmployeeChild {
            $employee = $this->employees->getActive($employeeId);
            /** @var EmployeeChild $child */
            $child = EmployeeChild::query()->create([
                'employee_id' => $employee->id,
                ...self::normalize($data),
            ]);

            $this->audit->record('hr.employee.child_added', 'hr_employee', $employee->id, [
                'after' => $child->toApiArray(),
            ]);

            return $child;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(string $employeeId, string $childId, array $data): EmployeeChild
    {
        return $this->database->transaction(function () use ($employeeId, $childId, $data): EmployeeChild {
            $employee = $this->employees->getActive($employeeId);
            $child = $this->find($employee, $childId);
            $changes = [];

            foreach (['first_name', 'last_name', 'birth_date', 'gender', 'notes'] as $field) {
                if (! array_key_exists($field, $data)) {
                    continue;
                }

                $value = $data[$field];
                $changes[$field] = $field === 'first_name'
                    ? trim((string) $value)
                    : self::nullableString($value);
            }

            $before = $child->only(array_keys($changes));
            $child->fill($changes);
            $changed = array_keys($child->getDirty());

            if ($changed !== []) {
                $child->save();
                $this->audit->record('hr.employee.child_updated', 'hr_employee', $employee->id, [
                    'child_id' => $child->id,
                    'before' => array_intersect_key($before, array_flip($changed)),
                    'after' => $child->only($changed),
                ]);
            }

            return $child;
        });
    }

    public function remove(string $employeeId, string $childId): void
    {
        $this->database->transaction(function () use ($employeeId, $childId): void {
            $employee = $this->employees->getActive($employeeId);
            $child = $this->find($employee, $childId);
            $snapshot = $child->toApiArray();
            $child->delete();

            $this->audit->record('hr.employee.child_removed', 'hr_employee', $employee->id, [
                'before' => $snapshot,
            ]);
        });
    }

    private function find(Employee $employee, string $childId): EmployeeChild
    {
        $child = EmployeeChild::query()
            ->where('employee_id', $employee->id)
            ->find($childId);

        if (! $child instanceof EmployeeChild) {
            throw EmployeeChildNotFound::withId($childId);
        }

        return $child;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{first_name: string, last_name: string|null, birth_date: string|null, gender: string|null, notes: string|null}
     */
    private static function normalize(array $data): array
    {
        return [
            'first_name' => trim((string) ($data['first_name'] ?? '')),
            'last_name' => self::nullableString($data['last_name'] ?? null),
            'birth_date' => self::nullableString($data['birth_date'] ?? null),
            'gender' => self::nullableString($data['gender'] ?? null),
            'notes' => self::nullableString($data['notes'] ?? null),
        ];
    }

    private static function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
