<?php

declare(strict_types=1);

namespace Afree\Crm\Http\Web\Concerns;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\MenuItem;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Crm\Domain\CrmClosed;
use Afree\Crm\Domain\CrmInvalid;
use Afree\Crm\Domain\CrmNotFound;
use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Partners\Contracts\PartnerSummary;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

trait HandlesCrmWeb
{
    /**
     * @return array{leads_read: bool, leads_create: bool, leads_update: bool, leads_convert: bool, opportunities_read: bool, opportunities_create: bool, opportunities_update: bool, opportunities_close: bool, activities_read: bool, activities_manage: bool}
     */
    protected function abilities(Request $request, Authorizer $authorizer): array
    {
        $user = $request->user();

        return [
            'leads_read' => $authorizer->allows($user, 'crm.lead.read'),
            'leads_create' => $authorizer->allows($user, 'crm.lead.create'),
            'leads_update' => $authorizer->allows($user, 'crm.lead.update'),
            'leads_convert' => $authorizer->allows($user, 'crm.lead.convert'),
            'opportunities_read' => $authorizer->allows($user, 'crm.opportunity.read'),
            'opportunities_create' => $authorizer->allows($user, 'crm.opportunity.create'),
            'opportunities_update' => $authorizer->allows($user, 'crm.opportunity.update'),
            'opportunities_close' => $authorizer->allows($user, 'crm.opportunity.close'),
            'activities_read' => $authorizer->allows($user, 'crm.activity.read'),
            'activities_manage' => $authorizer->allows($user, 'crm.activity.manage'),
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

    /**
     * Partner names shown next to the CRM records, read through the public
     * contract of afree_partners.
     *
     * @param  iterable<string|null>  $partnerIds
     * @return array<string, PartnerSummary>
     */
    protected function partners(PartnerDirectory $directory, iterable $partnerIds): array
    {
        $partners = [];

        foreach ($partnerIds as $partnerId) {
            if ($partnerId === null || isset($partners[$partnerId])) {
                continue;
            }

            $summary = $directory->lookup($partnerId);

            if ($summary !== null) {
                $partners[$partnerId] = $summary;
            }
        }

        return $partners;
    }

    protected function notFound(CrmNotFound $e): never
    {
        throw new NotFoundHttpException($e->getMessage(), $e);
    }

    protected function failure(CrmClosed|CrmInvalid $e): RedirectResponse
    {
        return back()->withInput()->withErrors(['crm' => $e->getMessage()]);
    }
}
