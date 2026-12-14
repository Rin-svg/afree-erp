<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Base\Identity\User;
use App\Security\MfaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class MfaController
{
    public function index(Request $request, MfaService $mfa, Navigation $navigation): View
    {
        $user = $this->user($request);
        $encryptedSecret = $request->session()->get('mfa_setup_secret');
        $secret = is_string($encryptedSecret) ? Crypt::decryptString($encryptedSecret) : null;

        return view('account.security', [
            'navigation' => $navigation->for($user),
            'enabledAt' => $user->mfa_enabled_at,
            'pendingSecret' => $secret,
            'provisioningUri' => $secret === null
                ? null
                : $mfa->provisioningUri($user->email, $secret, (string) config('app.name')),
            'unusedRecoveryCodes' => DB::table('base_user_recovery_codes')
                ->where('user_id', $user->getKey())
                ->whereNull('used_at')
                ->count(),
            'recoveryCodes' => $request->session()->pull('recovery_codes', []),
        ]);
    }

    public function startSetup(Request $request, MfaService $mfa): RedirectResponse
    {
        $user = $this->user($request);
        if ($user->mfa_enabled_at !== null) {
            return redirect()->route('account.security')->with('status', 'La double authentification est déjà activée.');
        }

        $secret = $mfa->generateSecret();
        $request->session()->put('mfa_setup_secret', Crypt::encryptString($secret));

        return redirect()->route('account.security')->with('status', 'Ajoutez ce compte à votre application d’authentification, puis confirmez le code.');
    }

    public function enable(Request $request, MfaService $mfa, AuditTrail $audit): RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'regex:/^\d{6}$/']]);
        $user = $this->user($request);
        $encryptedSecret = $request->session()->get('mfa_setup_secret');
        if ($user->mfa_enabled_at !== null || ! is_string($encryptedSecret)) {
            throw ValidationException::withMessages(['code' => 'Recommencez la configuration de la double authentification.']);
        }

        $secret = Crypt::decryptString($encryptedSecret);
        $codes = DB::transaction(function () use ($user, $secret, $validated, $mfa, $audit): array {
            $lockedUser = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            if ($lockedUser->mfa_enabled_at !== null || ! $mfa->consumeTotp($lockedUser, $secret, $validated['code'])) {
                throw ValidationException::withMessages(['code' => 'Le code est invalide ou a déjà été utilisé.']);
            }

            $lockedUser->forceFill([
                'mfa_secret' => Crypt::encryptString($secret),
                'mfa_enabled_at' => now(),
                'auth_version' => (int) $lockedUser->auth_version + 1,
                'remember_token' => Str::random(60),
            ])->save();
            $lockedUser->tokens()->delete();
            $codes = $mfa->replaceRecoveryCodes($lockedUser);
            $audit->record('base.user.mfa_enabled', 'base_user', (string) $lockedUser->getKey());

            return $codes;
        });

        $request->session()->forget('mfa_setup_secret');
        $user->refresh();
        $request->session()->put('auth_version', $user->auth_version);

        return redirect()->route('account.security')
            ->with('status', 'Double authentification activée. Conservez vos codes de récupération dans un endroit sûr.')
            ->with('recovery_codes', $codes);
    }

    public function disable(Request $request, MfaService $mfa, AuditTrail $audit): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
            'code' => ['required', 'string', 'max:40'],
        ]);
        $user = $this->user($request);

        if ($user->mfa_enabled_at === null || ! Hash::check($validated['password'], $user->getAuthPassword())) {
            throw ValidationException::withMessages(['password' => 'Le mot de passe ou le code de double authentification est incorrect.']);
        }

        DB::transaction(function () use ($user, $validated, $mfa, $audit): void {
            $lockedUser = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            if ($lockedUser->mfa_enabled_at === null || ! is_string($lockedUser->mfa_secret)) {
                throw ValidationException::withMessages(['code' => 'Le mot de passe ou le code de double authentification est incorrect.']);
            }
            $secret = Crypt::decryptString((string) $lockedUser->mfa_secret);
            $validCode = preg_match('/^\d{6}$/', $validated['code']) === 1
                ? $mfa->consumeTotp($lockedUser, $secret, $validated['code'])
                : $mfa->consumeRecoveryCode($lockedUser, $validated['code']);

            if (! $validCode) {
                throw ValidationException::withMessages(['code' => 'Le mot de passe ou le code de double authentification est incorrect.']);
            }

            $lockedUser->forceFill([
                'mfa_secret' => null,
                'mfa_enabled_at' => null,
                'mfa_last_counter' => null,
                'auth_version' => (int) $lockedUser->auth_version + 1,
            ])->save();
            $lockedUser->tokens()->delete();
            DB::table('base_user_recovery_codes')->where('user_id', $lockedUser->getKey())->delete();
            $audit->record('base.user.mfa_disabled', 'base_user', (string) $lockedUser->getKey());
        });

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Double authentification désactivée. Reconnectez-vous.');
    }

    public function challenge(Request $request): View|RedirectResponse
    {
        $userId = $request->session()->get('mfa_login_user_id');
        $expiresAt = $request->session()->get('mfa_login_expires_at');
        if (! is_string($userId) || ! is_int($expiresAt) || $expiresAt < time()) {
            $request->session()->forget(['mfa_login_user_id', 'mfa_login_remember', 'mfa_login_expires_at']);

            return redirect()->route('login')->with('status', 'Connectez-vous avant de saisir votre code de double authentification.');
        }

        return view('auth.mfa-challenge');
    }

    public function verifyChallenge(
        Request $request,
        MfaService $mfa,
        AuditTrail $audit,
    ): RedirectResponse {
        $validated = $request->validate(['code' => ['required', 'string', 'max:40']]);
        $userId = $request->session()->get('mfa_login_user_id');
        $expiresAt = $request->session()->get('mfa_login_expires_at');

        if (! is_string($userId) || ! is_int($expiresAt) || $expiresAt < time()) {
            $request->session()->forget(['mfa_login_user_id', 'mfa_login_remember', 'mfa_login_expires_at']);
            throw ValidationException::withMessages(['code' => 'Cette demande de connexion a expiré. Recommencez.']);
        }

        $user = User::query()
            ->whereKey($userId)
            ->where('is_active', true)
            ->whereNotNull('mfa_enabled_at')
            ->first();

        if (! $user instanceof User) {
            $request->session()->forget(['mfa_login_user_id', 'mfa_login_remember', 'mfa_login_expires_at']);
            throw ValidationException::withMessages(['code' => 'Le code est invalide. Recommencez la connexion.']);
        }

        $encryptedSecret = $user->mfa_secret;
        if (! is_string($encryptedSecret)) {
            throw ValidationException::withMessages(['code' => 'Le code est invalide. Recommencez la connexion.']);
        }
        $secret = Crypt::decryptString($encryptedSecret);
        $validCode = preg_match('/^\d{6}$/', $validated['code']) === 1
            ? $mfa->consumeTotp($user, $secret, $validated['code'])
            : $mfa->consumeRecoveryCode($user, $validated['code']);

        if (! $validCode) {
            throw ValidationException::withMessages(['code' => 'Le code est invalide ou a déjà été utilisé.']);
        }

        $remember = (bool) $request->session()->get('mfa_login_remember', false);
        $request->session()->forget(['mfa_login_user_id', 'mfa_login_remember', 'mfa_login_expires_at']);
        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put('auth_version', $user->auth_version);
        $user->forceFill(['last_login_at' => now()])->save();
        $audit->record('base.user.mfa_login', 'base_user', (string) $user->getKey());

        return redirect()->intended(route('dashboard'));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
