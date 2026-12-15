<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Afree\Base\Identity\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final class AuthenticatedSessionController
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => mb_strtolower(trim($email))]);
        }

        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => __('ui.validation.email_required'),
            'email.email' => __('ui.validation.email_invalid'),
            'password.required' => __('ui.validation.password_required'),
        ]);

        if (! Auth::validate([...$credentials, 'is_active' => true])) {
            throw ValidationException::withMessages([
                'email' => __('ui.auth.invalid_credentials'),
            ]);
        }

        $user = User::query()
            ->where('email', $credentials['email'])
            ->where('is_active', true)
            ->first();

        if (! $user instanceof User) {
            throw ValidationException::withMessages([
                'email' => __('ui.auth.invalid_credentials'),
            ]);
        }

        $request->session()->regenerate();

        if ($user->mfa_enabled_at !== null) {
            $request->session()->put([
                'mfa_login_user_id' => (string) $user->getKey(),
                'mfa_login_remember' => $request->boolean('remember'),
                'mfa_login_expires_at' => time() + 300,
            ]);

            return redirect()->route('login.mfa');
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->put('auth_version', $user->auth_version);
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $locale = app()->getLocale();
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('locale', $locale);

        return redirect()->route('login');
    }
}
