<?php

declare(strict_types=1);

namespace Afree\Org\Http\Web\Concerns;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\MenuItem;
use Afree\Base\Contracts\Navigation\Navigation;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;

trait HandlesOrgWeb
{
    /**
     * @return array{profile_manage: bool, site_read: bool, site_manage: bool, department_read: bool, department_manage: bool, team_read: bool, team_manage: bool, account_manage: bool}
     */
    protected function abilities(Request $request, Authorizer $authorizer): array
    {
        $user = $request->user();

        return [
            'profile_manage' => $authorizer->allows($user, 'org.profile.manage'),
            'site_read' => $authorizer->allows($user, 'org.site.read'),
            'site_manage' => $authorizer->allows($user, 'org.site.manage'),
            'department_read' => $authorizer->allows($user, 'org.department.read'),
            'department_manage' => $authorizer->allows($user, 'org.department.manage'),
            'team_read' => $authorizer->allows($user, 'org.team.read'),
            'team_manage' => $authorizer->allows($user, 'org.team.manage'),
            'account_manage' => $authorizer->allows($user, 'org.account.manage'),
        ];
    }

    /**
     * @return list<MenuItem>
     */
    protected function navigation(Request $request, Navigation $navigation): array
    {
        $user = $request->user();

        if ($user === null) {
            throw new AuthenticationException;
        }

        /** @var list<MenuItem> $items */
        $items = $navigation->for($user);

        return $items;
    }
}
