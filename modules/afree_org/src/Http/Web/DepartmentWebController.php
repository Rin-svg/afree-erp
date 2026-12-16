<?php

declare(strict_types=1);

namespace Afree\Org\Http\Web;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Org\Http\Web\Concerns\HandlesOrgWeb;
use Afree\Org\Infrastructure\Department;
use Afree\Org\Infrastructure\Site;
use Afree\Org\Support\InputSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class DepartmentWebController
{
    use HandlesOrgWeb;

    public function index(Request $request, Navigation $navigation, Authorizer $authorizer): View
    {
        $validated = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
        $search = is_string($validated['q'] ?? null) ? InputSanitizer::cleanText($validated['q']) : null;
        $query = Department::query();

        if ($search !== null && $search !== '') {
            $pattern = InputSanitizer::likePattern($search);
            $query->where(static function ($builder) use ($pattern): void {
                $builder->whereRaw("LOWER(code) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $departments = $query->orderBy('code')->limit(100)->get();
        $sites = Site::query()->orderBy('code')->get(['id', 'code', 'name']);

        /** @var view-string $view */
        $view = 'org::org.departments.index';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'departments' => $departments,
            'sites' => $sites,
            'search' => $search,
        ]);
    }

    public function create(Request $request, Navigation $navigation, Authorizer $authorizer): View
    {
        /** @var view-string $view */
        $view = 'org::org.departments.create';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'department' => null,
            'sites' => Site::query()->orderBy('code')->get(['id', 'code', 'name']),
            'departments' => Department::query()->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(Request $request, AuditTrail $audit, OrganizationContext $orgContext): RedirectResponse
    {
        $organizationId = $orgContext->require();

        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'code' => [
                'required',
                'string',
                'max:32',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('org_departments', 'code')->where('organization_id', $organizationId),
            ],
            'name' => ['required', 'string', 'max:120'],
            'site_id' => ['nullable', 'uuid', Rule::exists('org_sites', 'id')->where('organization_id', $organizationId)],
            'parent_id' => ['nullable', 'uuid', Rule::exists('org_departments', 'id')->where('organization_id', $organizationId)],
        ]);

        $input = InputSanitizer::cleanArray($input, ['name']);

        DB::transaction(static function () use ($input, $audit): void {
            $department = Department::query()->create($input);
            $audit->record('org.department.created', 'org_department', $department->id, ['code' => $department->code]);
        });

        return redirect()
            ->route('org.departments.index')
            ->with('status', __('org::ui.departments.created'));
    }

    public function edit(
        Request $request,
        string $department,
        Navigation $navigation,
        Authorizer $authorizer,
    ): View {
        $found = Department::query()->findOrFail($department);

        /** @var view-string $view */
        $view = 'org::org.departments.edit';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'department' => $found,
            'sites' => Site::query()->orderBy('code')->get(['id', 'code', 'name']),
            'departments' => Department::query()->whereKeyNot($found->id)->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function update(
        Request $request,
        string $department,
        AuditTrail $audit,
        OrganizationContext $orgContext,
    ): RedirectResponse {
        $found = Department::query()->findOrFail($department);
        $organizationId = $orgContext->require();

        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'site_id' => ['nullable', 'uuid', Rule::exists('org_sites', 'id')->where('organization_id', $organizationId)],
            'parent_id' => ['nullable', 'uuid', Rule::exists('org_departments', 'id')->where('organization_id', $organizationId)],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (($input['parent_id'] ?? null) === $found->id) {
            throw ValidationException::withMessages([
                'parent_id' => __('org::ui.departments.self_parent'),
            ]);
        }

        $input = InputSanitizer::cleanArray($input, ['name']);

        DB::transaction(static function () use ($found, $input, $audit): void {
            $found->update($input);
            $audit->record('org.department.updated', 'org_department', $found->id, ['code' => $found->code]);
        });

        return redirect()
            ->route('org.departments.index')
            ->with('status', __('org::ui.departments.updated'));
    }
}
