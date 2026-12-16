<?php

declare(strict_types=1);

namespace Afree\Org\Http\Web;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Org\Http\Web\Concerns\HandlesOrgWeb;
use Afree\Org\Infrastructure\Site;
use Afree\Org\Support\InputSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class SiteWebController
{
    use HandlesOrgWeb;

    public function index(Request $request, Navigation $navigation, Authorizer $authorizer): View
    {
        $validated = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
        $search = is_string($validated['q'] ?? null) ? InputSanitizer::cleanText($validated['q']) : null;
        $query = Site::query();

        if ($search !== null && $search !== '') {
            $pattern = InputSanitizer::likePattern($search);
            $query->where(static function ($builder) use ($pattern): void {
                $builder->whereRaw("LOWER(code) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $sites = $query->orderBy('code')->limit(100)->get();

        /** @var view-string $view */
        $view = 'org::org.sites.index';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'sites' => $sites,
            'search' => $search,
        ]);
    }

    public function create(Request $request, Navigation $navigation, Authorizer $authorizer): View
    {
        /** @var view-string $view */
        $view = 'org::org.sites.create';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'site' => null,
        ]);
    }

    public function store(Request $request, AuditTrail $audit, OrganizationContext $orgContext): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'code' => [
                'required',
                'string',
                'max:32',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('org_sites', 'code')->where('organization_id', $orgContext->require()),
            ],
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'is_headquarters' => ['sometimes', 'boolean'],
        ]);

        $input = InputSanitizer::cleanArray($input, ['name', 'address', 'city', 'country_code']);

        DB::transaction(static function () use ($input, $audit): void {
            $site = Site::query()->create($input);
            $audit->record('org.site.created', 'org_site', $site->id, ['code' => $site->code]);
        });

        return redirect()
            ->route('org.sites.index')
            ->with('status', __('org::ui.sites.created'));
    }

    public function edit(
        Request $request,
        string $site,
        Navigation $navigation,
        Authorizer $authorizer,
    ): View {
        $found = Site::query()->findOrFail($site);

        /** @var view-string $view */
        $view = 'org::org.sites.edit';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'site' => $found,
        ]);
    }

    public function update(Request $request, string $site, AuditTrail $audit): RedirectResponse
    {
        $found = Site::query()->findOrFail($site);

        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'is_headquarters' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $input = InputSanitizer::cleanArray($input, ['name', 'address', 'city', 'country_code']);

        DB::transaction(static function () use ($found, $input, $audit): void {
            $found->update($input);
            $audit->record('org.site.updated', 'org_site', $found->id, ['code' => $found->code]);
        });

        return redirect()
            ->route('org.sites.index')
            ->with('status', __('org::ui.sites.updated'));
    }
}
