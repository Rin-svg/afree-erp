<?php

declare(strict_types=1);

namespace Afree\Base\Http\Middleware;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Identity\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireMfaForPrivilegedUser
{
    public function __construct(private readonly Authorizer $authorizer) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User
            || $user->mfa_enabled_at !== null
            || ! ($this->authorizer->allows($user, 'base.users.manage')
                || $this->authorizer->allows($user, 'base.roles.manage')
                || $this->authorizer->allows($user, 'base.organization.manage'))
            || $request->routeIs('account.security', 'account.security.*', 'logout')) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            throw new AuthorizationException('Multifactor authentication is required for privileged API access.');
        }

        return redirect()->route('account.security')
            ->with('status', __('ui.validation.mfa_required_privileged'));
    }
}
