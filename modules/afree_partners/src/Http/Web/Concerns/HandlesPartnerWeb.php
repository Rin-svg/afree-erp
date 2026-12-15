<?php

declare(strict_types=1);

namespace Afree\Partners\Http\Web\Concerns;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\MenuItem;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Partners\Domain\PartnerArchived;
use Afree\Partners\Domain\PartnerInvalid;
use Afree\Partners\Domain\PartnerNotFound;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

trait HandlesPartnerWeb
{
    /**
     * @return array{read: bool, create: bool, update: bool, archive: bool, import: bool, contacts_read: bool, contacts_manage: bool, addresses_read: bool, addresses_manage: bool}
     */
    protected function abilities(Request $request, Authorizer $authorizer): array
    {
        $user = $request->user();

        return [
            'read' => $authorizer->allows($user, 'partners.partner.read'),
            'create' => $authorizer->allows($user, 'partners.partner.create'),
            'update' => $authorizer->allows($user, 'partners.partner.update'),
            'archive' => $authorizer->allows($user, 'partners.partner.archive'),
            'import' => $authorizer->allows($user, 'partners.partner.import'),
            'contacts_read' => $authorizer->allows($user, 'partners.contact.read'),
            'contacts_manage' => $authorizer->allows($user, 'partners.contact.manage'),
            'addresses_read' => $authorizer->allows($user, 'partners.address.read'),
            'addresses_manage' => $authorizer->allows($user, 'partners.address.manage'),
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

    protected function notFound(PartnerNotFound $e): never
    {
        throw new NotFoundHttpException($e->getMessage(), $e);
    }

    protected function failure(PartnerArchived|PartnerInvalid $e): RedirectResponse
    {
        return back()->withInput()->withErrors(['partner' => $e->getMessage()]);
    }
}
