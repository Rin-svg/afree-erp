<?php

declare(strict_types=1);

namespace Afree\Base\Http\Middleware;

use Afree\Base\Contracts\Organizations\HasOrganization;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Closure;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the organization of the current request.
 *
 * The organization always comes from the authenticated principal, never from
 * a header or a parameter. While the MVP installs one organization per
 * deployment, an installation with exactly one organization uses it for
 * unauthenticated requests too (configurable). Otherwise the context stays
 * empty and organization-scoped data access fails closed.
 */
final class ResolveOrganization
{
    public function __construct(
        private readonly OrganizationContext $organizations,
        private readonly AuthFactory $auth,
        private readonly ConnectionInterface $database,
        private readonly bool $singleOrganizationFallback = true,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $this->auth->guard()->user();

        if ($user instanceof HasOrganization) {
            $this->organizations->set($user->organizationId());
        } elseif ($this->singleOrganizationFallback) {
            $this->organizations->set($this->soleOrganizationId());
        }

        return $next($request);
    }

    private function soleOrganizationId(): ?string
    {
        $ids = $this->database->table('base_organizations')->limit(2)->pluck('id')->all();

        return count($ids) === 1 ? (string) $ids[0] : null;
    }
}
