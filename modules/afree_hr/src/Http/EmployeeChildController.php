<?php

declare(strict_types=1);

namespace Afree\Hr\Http;

use Afree\Hr\Application\Employees\EmployeeLookup;
use Afree\Hr\Application\Employees\ManageEmployeeChildren;
use Afree\Hr\Infrastructure\Employee;
use Afree\Hr\Infrastructure\EmployeeChild;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** API des enfants rattachés au dossier d'un employé. */
final class EmployeeChildController
{
    use MapsHrErrors;

    public function index(string $employee, EmployeeLookup $employees): JsonResponse
    {
        $found = $this->mapErrors(static fn (): Employee => $employees->get($employee));

        return new JsonResponse([
            'data' => $found->children()->get()->map->toApiArray()->all(),
        ]);
    }

    public function store(string $employee, Request $request, EmployeeRules $rules, ManageEmployeeChildren $children): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($rules->forChild(true));
        $child = $this->mapErrors(static fn (): EmployeeChild => $children->add($employee, $input));

        return new JsonResponse(['data' => $child->toApiArray()], 201);
    }

    public function update(string $employee, string $child, Request $request, EmployeeRules $rules, ManageEmployeeChildren $children): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($rules->forChild(false));
        $updated = $this->mapErrors(static fn (): EmployeeChild => $children->update($employee, $child, $input));

        return new JsonResponse(['data' => $updated->toApiArray()]);
    }

    public function destroy(string $employee, string $child, ManageEmployeeChildren $children): Response
    {
        $this->mapErrors(static function () use ($employee, $child, $children): bool {
            $children->remove($employee, $child);

            return true;
        });

        return response()->noContent();
    }
}
