<?php

declare(strict_types=1);

namespace Afree\Org\Http;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Org\Infrastructure\Department;
use Afree\Org\Support\InputSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class DepartmentController
{
    public function index(Request $request): JsonResponse
    {
        $query = Department::query();
        $search = InputSanitizer::cleanText($request->string('q')->toString());

        if ($search !== null && $search !== '') {
            $pattern = InputSanitizer::likePattern($search);
            $query->where(static function ($builder) use ($pattern): void {
                $builder->whereRaw("LOWER(code) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $departments = $query->orderBy('code')->limit(100)->get();

        return new JsonResponse([
            'data' => $departments->map(static fn (Department $dept): array => $dept->toApiArray())->all(),
        ]);
    }

    public function store(Request $request, AuditTrail $audit, OrganizationContext $orgContext): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'code' => [
                'required',
                'string',
                'max:32',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('org_departments', 'code')->where('organization_id', $orgContext->require()),
            ],
            'name' => ['required', 'string', 'max:120'],
            'site_id' => ['nullable', 'uuid', Rule::exists('org_sites', 'id')->where('organization_id', $orgContext->require())],
            'parent_id' => ['nullable', 'uuid', Rule::exists('org_departments', 'id')->where('organization_id', $orgContext->require())],
        ]);

        $input = InputSanitizer::cleanArray($input, ['name']);

        $department = DB::transaction(static function () use ($input, $audit): Department {
            $department = Department::query()->create($input);
            $audit->record('org.department.created', 'org_department', $department->id, ['code' => $department->code]);

            return $department;
        });

        return new JsonResponse(['data' => $department->toApiArray()], 201);
    }

    public function update(Request $request, string $departmentId, AuditTrail $audit, OrganizationContext $orgContext): JsonResponse
    {
        $department = Department::query()->findOrFail($departmentId);

        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'site_id' => ['nullable', 'uuid', Rule::exists('org_sites', 'id')->where('organization_id', $orgContext->require())],
            'parent_id' => ['nullable', 'uuid', Rule::exists('org_departments', 'id')->where('organization_id', $orgContext->require())],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (($input['parent_id'] ?? null) === $department->id) {
            throw ValidationException::withMessages([
                'parent_id' => __('org::ui.departments.self_parent'),
            ]);
        }

        $input = InputSanitizer::cleanArray($input, ['name']);

        DB::transaction(static function () use ($department, $input, $audit): void {
            $department->update($input);
            $audit->record('org.department.updated', 'org_department', $department->id, ['code' => $department->code]);
        });

        return new JsonResponse(['data' => $department->toApiArray()]);
    }
}
