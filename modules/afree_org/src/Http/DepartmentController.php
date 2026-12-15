<?php

declare(strict_types=1);

namespace Afree\Org\Http;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Org\Infrastructure\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class DepartmentController
{
    public function index(): JsonResponse
    {
        $departments = Department::query()->orderBy('code')->limit(100)->get();

        return new JsonResponse([
            'data' => $departments->map(static fn (Department $dept): array => $dept->toApiArray())->all(),
        ]);
    }

    public function store(Request $request, AuditTrail $audit, OrganizationContext $orgContext): JsonResponse
    {
        /** @var array{code: string, name: string, site_id?: string|null, parent_id?: string|null} $input */
        $input = $request->validate([
            'code' => [
                'required',
                'string',
                'max:32',
                Rule::unique('org_departments', 'code')->where('organization_id', $orgContext->require()),
            ],
            'name' => ['required', 'string', 'max:120'],
            'site_id' => ['nullable', 'uuid'],
            'parent_id' => ['nullable', 'uuid'],
        ]);

        $department = DB::transaction(static function () use ($input, $audit): Department {
            $department = Department::query()->create($input);
            $audit->record('org.department.created', 'org_department', $department->id, ['code' => $department->code]);

            return $department;
        });

        return new JsonResponse(['data' => $department->toApiArray()], 201);
    }

    public function update(Request $request, string $departmentId, AuditTrail $audit): JsonResponse
    {
        $department = Department::query()->findOrFail($departmentId);

        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'site_id' => ['nullable', 'uuid'],
            'parent_id' => ['nullable', 'uuid'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(static function () use ($department, $input, $audit): void {
            $department->update($input);
            $audit->record('org.department.updated', 'org_department', $department->id, ['code' => $department->code]);
        });

        return new JsonResponse(['data' => $department->toApiArray()]);
    }
}
