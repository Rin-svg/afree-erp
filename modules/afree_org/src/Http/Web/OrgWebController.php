<?php

declare(strict_types=1);

namespace Afree\Org\Http\Web;

use Afree\Org\Infrastructure\AccountAssignment;
use Afree\Org\Infrastructure\CompanyProfile;
use Afree\Org\Infrastructure\Department;
use Afree\Org\Infrastructure\Site;
use Afree\Org\Infrastructure\Team;
use Illuminate\Contracts\View\View;

final class OrgWebController
{
    public function index(): View
    {
        /** @var view-string $view */
        $view = 'afree_org::index';

        return view($view, [
            'profile' => CompanyProfile::query()->first(),
            'sites' => Site::query()->orderBy('code')->limit(50)->get(),
            'departments' => Department::query()->orderBy('code')->limit(50)->get(),
            'teams' => Team::query()->orderBy('code')->limit(50)->get(),
            'accounts' => AccountAssignment::query()->orderBy('created_at')->limit(50)->get(),
        ]);
    }
}
