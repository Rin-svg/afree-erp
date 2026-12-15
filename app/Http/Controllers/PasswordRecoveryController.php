<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Identity\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

final class PasswordRecoveryController
{
    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email', 'max:254']]);
        Password::sendResetLink(['email' => mb_strtolower(trim($validated['email']))]);

        return back()->with('status', 'Si un compte correspond à cette adresse, un lien de récupération lui sera envoyé.');
    }

    public function resetForm(string $token, Request $request): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(
        Request $request,
        OrganizationContext $organizations,
        AuditTrail $audit,
    ): RedirectResponse {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)],
        ]);

        $status = Password::reset([
            'email' => mb_strtolower(trim($validated['email'])),
            'password' => $validated['password'],
            'password_confirmation' => $request->input('password_confirmation'),
            'token' => $validated['token'],
        ], function (User $user, string $password) use ($organizations, $audit): void {
            DB::transaction(function () use ($user, $password, $organizations, $audit): void {
                $lockedUser = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
                $lockedUser->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                    'auth_version' => (int) $lockedUser->auth_version + 1,
                ])->save();
                $lockedUser->tokens()->delete();
                $organizations->runAs($lockedUser->organizationId(), function () use ($audit, $lockedUser): void {
                    $audit->record('base.user.password_reset', 'base_user', (string) $lockedUser->getKey());
                });
            });
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Le lien de récupération est invalide ou expiré. Demandez-en un nouveau.']);
        }

        return redirect()->route('login')->with('status', 'Mot de passe mis à jour. Connectez-vous avec votre nouveau mot de passe.');
    }
}
