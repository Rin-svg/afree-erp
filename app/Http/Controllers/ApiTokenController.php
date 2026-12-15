<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Base\Identity\PersonalAccessToken;
use Afree\Base\Identity\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\NewAccessToken;

final class ApiTokenController
{
    public function index(Request $request, Authorizer $authorizer, Navigation $navigation): View
    {
        $user = $this->user($request);
        $permissions = DB::table('base_permissions')
            ->orderBy('code')
            ->pluck('code')
            ->filter(fn (string $code): bool => $authorizer->allows($user, $code))
            ->values();

        return view('account.api-tokens', [
            'tokens' => $user->tokens()->latest()->get(),
            'permissions' => $permissions,
            'navigation' => $navigation->for($user),
            'defaultExpirationDays' => (int) config('afree.api_tokens.default_expiration_days', 90),
            'maximumExpirationDays' => (int) config('afree.api_tokens.maximum_expiration_days', 365),
        ]);
    }

    public function store(Request $request, Authorizer $authorizer, AuditTrail $audit, Navigation $navigation): View
    {
        $user = $this->user($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'abilities' => ['required', 'array', 'min:1', 'max:50'],
            'abilities.*' => ['required', 'string', 'distinct', 'exists:base_permissions,code'],
            'expires_in_days' => [
                'nullable',
                'integer',
                'min:1',
                'max:'.(int) config('afree.api_tokens.maximum_expiration_days', 365),
            ],
        ]);

        $abilities = array_values(array_unique($validated['abilities']));
        foreach ($abilities as $ability) {
            if (! $authorizer->allows($user, $ability)) {
                throw ValidationException::withMessages([
                    'abilities' => 'Un ou plusieurs droits sélectionnés ne sont pas accordés à votre compte.',
                ]);
            }
        }

        $expirationDays = (int) ($validated['expires_in_days'] ?? config('afree.api_tokens.default_expiration_days', 90));
        $expiresAt = now()->addDays($expirationDays);
        $createdToken = DB::transaction(function () use ($user, $validated, $abilities, $expiresAt, $audit): NewAccessToken {
            $createdToken = $user->createToken($validated['name'], $abilities, $expiresAt);
            $audit->record(
                'base.token.issued',
                'base_personal_access_token',
                (string) $createdToken->accessToken->getKey(),
                [],
                ['name' => $validated['name'], 'abilities' => $abilities, 'expires_at' => $expiresAt->toIso8601String()],
            );

            return $createdToken;
        });

        return view('account.api-token-created', [
            'plainTextToken' => $createdToken->plainTextToken,
            'navigation' => $navigation->for($user),
        ]);
    }

    public function destroy(Request $request, string $token, AuditTrail $audit): RedirectResponse
    {
        $user = $this->user($request);
        $personalAccessToken = $user->tokens()->whereKey($token)->firstOrFail();
        if (! $personalAccessToken instanceof PersonalAccessToken) {
            throw new \LogicException('Unexpected personal access token model.');
        }

        DB::transaction(function () use ($personalAccessToken, $audit): void {
            $audit->record(
                'base.token.revoked',
                'base_personal_access_token',
                (string) $personalAccessToken->getKey(),
                ['before' => [
                    'name' => $personalAccessToken->name,
                    'expires_at' => $personalAccessToken->expires_at?->toIso8601String(),
                ]],
            );
            $personalAccessToken->delete();
        });

        return redirect()->route('account.api-tokens')->with('status', 'Jeton révoqué.');
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
