<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Base\Identity\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;

final class AccountSettingsController
{
    public function edit(Request $request, Navigation $navigation): View
    {
        $user = $this->user($request);

        return view('account.profile', [
            'navigation' => $navigation->for($user),
            'user' => $user,
        ]);
    }

    public function update(Request $request, AuditTrail $audit): RedirectResponse
    {
        $user = $this->user($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'locale' => ['nullable', 'string', 'in:fr,en'],
        ]);
        $locale = $validated['locale'] ?? null;

        DB::transaction(function () use ($user, $validated, $locale, $audit): void {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $before = ['name' => $lockedUser->name, 'locale' => $lockedUser->locale];
            $lockedUser->forceFill([
                'name' => $validated['name'],
                'locale' => $locale,
            ])->save();
            $audit->record('base.user.settings_updated', 'base_user', $lockedUser->id, [
                'before' => $before,
                'after' => ['name' => $lockedUser->name, 'locale' => $lockedUser->locale],
            ]);
        });
        $user->refresh();

        if ($locale === null) {
            $request->session()->forget('locale');
            $organizationLocale = DB::table('base_organizations')
                ->where('id', $user->organization_id)
                ->value('locale');
            App::setLocale(is_string($organizationLocale) ? $organizationLocale : config('app.locale'));
        } else {
            $request->session()->put('locale', $locale);
            App::setLocale($locale);
        }

        return redirect()->route('account.profile')->with('status', __('ui.account.saved'));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
