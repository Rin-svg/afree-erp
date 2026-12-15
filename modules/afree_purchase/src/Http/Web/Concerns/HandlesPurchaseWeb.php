<?php

declare(strict_types=1);

namespace Afree\Purchase\Http\Web\Concerns;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\MenuItem;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Partners\Contracts\PartnerSummary;
use Afree\Purchase\Domain\PurchaseConflict;
use Afree\Purchase\Domain\PurchaseInvalid;
use Afree\Purchase\Domain\PurchaseNotFound;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

trait HandlesPurchaseWeb
{
    /**
     * @return array{orders_read: bool, orders_create: bool, orders_update: bool, orders_submit: bool, orders_approve: bool, orders_cancel: bool, receipts_read: bool, receipts_create: bool}
     */
    protected function abilities(Request $request, Authorizer $authorizer): array
    {
        $user = $request->user();

        return [
            'orders_read' => $authorizer->allows($user, 'purchase.order.read'),
            'orders_create' => $authorizer->allows($user, 'purchase.order.create'),
            'orders_update' => $authorizer->allows($user, 'purchase.order.update'),
            'orders_submit' => $authorizer->allows($user, 'purchase.order.submit'),
            'orders_approve' => $authorizer->allows($user, 'purchase.order.approve'),
            'orders_cancel' => $authorizer->allows($user, 'purchase.order.cancel'),
            'receipts_read' => $authorizer->allows($user, 'purchase.receipt.read'),
            'receipts_create' => $authorizer->allows($user, 'purchase.receipt.create'),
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
     * Supplier names shown next to the purchase orders, read through the
     * public contract of afree_partners.
     *
     * @param  iterable<string|null>  $supplierIds
     * @return array<string, PartnerSummary>
     */
    protected function partners(PartnerDirectory $directory, iterable $supplierIds): array
    {
        $partners = [];

        foreach ($supplierIds as $supplierId) {
            if ($supplierId === null || isset($partners[$supplierId])) {
                continue;
            }

            $summary = $directory->lookup($supplierId);

            if ($summary !== null) {
                $partners[$supplierId] = $summary;
            }
        }

        return $partners;
    }

    protected function notFound(PurchaseNotFound $e): never
    {
        throw new NotFoundHttpException($e->getMessage(), $e);
    }

    protected function failure(PurchaseConflict|PurchaseInvalid $e): RedirectResponse
    {
        return back()->withInput()->withErrors(['purchase' => $e->getMessage()]);
    }
}
