<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Base\Identity\User;
use DateTimeZone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class OrganizationSettingsController
{
    public function edit(Request $request, Navigation $navigation): View
    {
        $user = $this->user($request);
        $organization = DB::table('base_organizations')->where('id', $user->organization_id)->firstOrFail();

        return view('admin.organization', [
            'navigation' => $navigation->for($user),
            'organization' => $organization,
        ]);
    }

    public function update(Request $request, AuditTrail $audit): RedirectResponse
    {
        $user = $this->user($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'currency' => ['required', 'string', 'regex:/^[A-Za-z]{3}$/'],
            'locale' => ['required', 'string', 'in:fr,en'],
            'timezone' => ['required', 'string', Rule::in(array_unique([...DateTimeZone::listIdentifiers(), 'UTC']))],
        ]);
        $validated['currency'] = strtoupper($validated['currency']);

        DB::transaction(function () use ($user, $validated, $audit): void {
            $organization = DB::table('base_organizations')
                ->where('id', $user->organization_id)
                ->lockForUpdate()
                ->firstOrFail();
            $before = [
                'name' => $organization->name,
                'legal_name' => $organization->legal_name,
                'currency' => $organization->currency,
                'locale' => $organization->locale,
                'timezone' => $organization->timezone,
            ];
            DB::table('base_organizations')->where('id', $user->organization_id)->update([
                ...$validated,
                'updated_at' => now(),
            ]);
            $audit->record('base.organization.settings_updated', 'base_organization', $user->organization_id, [
                'before' => $before,
                'after' => $validated,
            ]);
        });

        if (! $request->session()->has('locale') && ! is_string($user->locale)) {
            App::setLocale($validated['locale']);
        }

        return redirect()->route('admin.organization')->with('status', __('ui.organization.saved'));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
