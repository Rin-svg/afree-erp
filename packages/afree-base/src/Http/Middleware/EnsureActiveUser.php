<?php

declare(strict_types=1);

namespace Afree\Base\Http\Middleware;

use Afree\Base\Identity\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureActiveUser
{
    public function __construct(private readonly AuthFactory $auth) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return $next($request);
        }

        $webUser = $this->auth->guard('web')->user();
        $sessionVersion = $request->hasSession()
            ? $request->session()->get('auth_version')
            : null;
        $sessionIsStale = $webUser instanceof User
            && $request->hasSession()
            && ($sessionVersion === null || (int) $sessionVersion !== (int) $webUser->auth_version);

        if (! $user->is_active || $sessionIsStale) {
            if ($webUser instanceof User) {
                $this->auth->guard('web')->logout();
            }

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            throw new AuthenticationException;
        }

        return $next($request);
    }
}
