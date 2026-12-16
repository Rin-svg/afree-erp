<?php

declare(strict_types=1);

namespace Afree\Org\Http\Web;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Org\Http\Web\Concerns\HandlesOrgWeb;
use Afree\Org\Infrastructure\CompanyProfile;
use Afree\Org\Support\InputSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ProfileWebController
{
    use HandlesOrgWeb;

    public function edit(
        Request $request,
        Navigation $navigation,
        Authorizer $authorizer,
        OrganizationContext $orgContext,
    ): View {
        $profile = CompanyProfile::query()
            ->where('organization_id', $orgContext->require())
            ->first();

        /** @var view-string $view */
        $view = 'org::org.profile';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'profile' => $profile,
        ]);
    }

    public function update(
        Request $request,
        AuditTrail $audit,
        OrganizationContext $orgContext,
    ): RedirectResponse {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'legal_name' => ['required', 'string', 'max:160'],
            'trade_name' => ['nullable', 'string', 'max:160'],
            'tax_id' => ['nullable', 'string', 'max:64'],
            'registration_number' => ['nullable', 'string', 'max:64'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'country_code' => ['nullable', 'string', 'size:2'],
        ]);

        $input = InputSanitizer::cleanArray($input, [
            'legal_name',
            'trade_name',
            'tax_id',
            'registration_number',
            'phone',
            'address',
            'city',
            'country_code',
        ]);

        $orgId = $orgContext->require();

        DB::transaction(static function () use ($orgId, $input, $audit): void {
            $profile = CompanyProfile::query()->updateOrCreate(
                ['organization_id' => $orgId],
                $input,
            );
            $audit->record('org.profile.updated', 'org_company_profile', $profile->id, [
                'legal_name' => $profile->legal_name,
            ]);
        });

        return redirect()
            ->route('org.profile.edit')
            ->with('status', __('org::ui.profile.saved'));
    }
}
