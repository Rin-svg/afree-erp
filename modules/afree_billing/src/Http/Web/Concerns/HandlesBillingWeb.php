<?php

declare(strict_types=1);

namespace Afree\Billing\Http\Web\Concerns;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\MenuItem;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Billing\Application\ProductCatalog;
use Afree\Billing\Domain\BillingConflict;
use Afree\Billing\Domain\BillingInvalid;
use Afree\Billing\Domain\BillingNotFound;
use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Partners\Contracts\PartnerSummary;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

trait HandlesBillingWeb
{
    /**
     * @return array{orders_read: bool, orders_create: bool, orders_update: bool, orders_submit: bool, orders_approve: bool, orders_cancel: bool, receipts_read: bool, receipts_create: bool}
     */
    protected function abilities(Request $request, Authorizer $authorizer): array
    {
        $user = $request->user();

        return [
            'orders_read' => $authorizer->allows($user, 'billing.order.read'),
            'orders_create' => $authorizer->allows($user, 'billing.order.create'),
            'orders_update' => $authorizer->allows($user, 'billing.order.update'),
            'orders_submit' => $authorizer->allows($user, 'billing.order.submit'),
            'orders_approve' => $authorizer->allows($user, 'billing.order.approve'),
            'orders_cancel' => $authorizer->allows($user, 'billing.order.cancel'),
            'receipts_read' => $authorizer->allows($user, 'billing.receipt.read'),
            'receipts_create' => $authorizer->allows($user, 'billing.receipt.create'),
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
     * Supplier names shown next to the billing orders, read through the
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

    /**
     * Selection list of the active suppliers, read through the public contract
     * of afree_partners. The supplier of an existing order stays in the list
     * even when it was archived after the order was created.
     *
     * @return array<string, string> supplier id => name
     */
    protected function supplierOptions(PartnerDirectory $directory, ?string $currentSupplierId = null): array
    {
        $options = [];

        foreach ($directory->searchSuppliers(null, 100) as $supplier) {
            $options[$supplier->id] = $supplier->name;
        }

        if ($currentSupplierId !== null && ! isset($options[$currentSupplierId])) {
            $current = $directory->lookup($currentSupplierId);

            if ($current !== null) {
                $options[$currentSupplierId] = $current->name;
            }
        }

        return $options;
    }

    /**
     * Selection list of the active products, read through the public contract
     * of afree_catalog.
     *
     * @return array<string, string> product id => "SKU — Name"
     */
    protected function productOptions(ProductCatalog $catalog): array
    {
        $options = [];

        foreach ($catalog->orderable(null, 100) as $product) {
            $options[$product->id] = $product->sku.' — '.$product->name;
        }

        return $options;
    }

    protected function notFound(BillingNotFound $e): never
    {
        throw new NotFoundHttpException($e->getMessage(), $e);
    }

    protected function failure(BillingConflict|BillingInvalid $e): RedirectResponse
    {
        return back()->withInput()->withErrors(['billing' => $e->getMessage()]);
    }
}
