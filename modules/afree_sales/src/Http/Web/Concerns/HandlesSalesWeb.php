<?php

declare(strict_types=1);

namespace Afree\Sales\Http\Web\Concerns;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\MenuItem;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Sales\Domain\SalesConflict;
use Afree\Sales\Domain\SalesInvalid;
use Afree\Sales\Domain\SalesNotFound;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

trait HandlesSalesWeb
{
    /**
     * @return array{quotes_read: bool, quotes_create: bool, quotes_update: bool, quotes_manage: bool, orders_read: bool, orders_create: bool, orders_update: bool, orders_confirm: bool, orders_cancel: bool, deliveries_read: bool, deliveries_create: bool}
     */
    protected function abilities(Request $request, Authorizer $authorizer): array
    {
        $user = $request->user();

        return [
            'quotes_read' => $authorizer->allows($user, 'sales.quote.read'),
            'quotes_create' => $authorizer->allows($user, 'sales.quote.create'),
            'quotes_update' => $authorizer->allows($user, 'sales.quote.update'),
            'quotes_manage' => $authorizer->allows($user, 'sales.quote.manage'),
            'orders_read' => $authorizer->allows($user, 'sales.order.read'),
            'orders_create' => $authorizer->allows($user, 'sales.order.create'),
            'orders_update' => $authorizer->allows($user, 'sales.order.update'),
            'orders_confirm' => $authorizer->allows($user, 'sales.order.confirm'),
            'orders_cancel' => $authorizer->allows($user, 'sales.order.cancel'),
            'deliveries_read' => $authorizer->allows($user, 'sales.delivery.read'),
            'deliveries_create' => $authorizer->allows($user, 'sales.delivery.create'),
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

    protected function notFound(SalesNotFound $e): never
    {
        throw new NotFoundHttpException($e->getMessage(), $e);
    }

    protected function failure(SalesConflict|SalesInvalid $e): RedirectResponse
    {
        return back()->withInput()->withErrors(['sales' => $e->getMessage()]);
    }
}
