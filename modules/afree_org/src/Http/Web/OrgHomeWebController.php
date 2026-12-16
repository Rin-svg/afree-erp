<?php

declare(strict_types=1);

namespace Afree\Org\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Identity\AccountAdministration;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Org\Http\Web\Concerns\HandlesOrgWeb;
use Afree\Org\Infrastructure\Department;
use Afree\Org\Infrastructure\Site;
use Afree\Org\Infrastructure\Team;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class OrgHomeWebController
{
    use HandlesOrgWeb;

    public function __invoke(
        Request $request,
        Navigation $navigation,
        Authorizer $authorizer,
        AccountAdministration $accounts,
    ): View {
        $abilities = $this->abilities($request, $authorizer);

        /** @var view-string $view */
        $view = 'org::org.index';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $abilities,
            'counts' => [
                'sites' => $abilities['site_read'] ? Site::query()->count() : null,
                'departments' => $abilities['department_read'] ? Department::query()->count() : null,
                'teams' => $abilities['team_read'] ? Team::query()->count() : null,
                'accounts' => $abilities['account_manage'] ? count($accounts->listUsers()) : null,
            ],
        ]);
    }
}
