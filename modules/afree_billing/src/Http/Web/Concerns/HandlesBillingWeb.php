<?php

declare(strict_types=1);

namespace Afree\Billing\Http\Web\Concerns;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\MenuItem;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Partners\Contracts\PartnerSummary;
use Afree\Billing\Domain\BillingConflict;
use Afree\Billing\Domain\BillingInvalid;
use Afree\Billing\Domain\BillingNotFound;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

trait HandlesBillingWeb
{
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

    protected function navigation(Request $request, Navigation $navigation): array
    {
        $user = $request->user();

        if ($user === null) {
            throw new AuthenticationException;
        }

        $items = $navigation->for($user);

        return $items;
    }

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

    protected function notFound(BillingNotFound $e): never
    {
        throw new NotFoundHttpException($e->getMessage(), $e);
    }

    protected function failure(BillingConflict|BillingInvalid $e): RedirectResponse
    {
        return back()->withInput()->withErrors(['billing' => $e->getMessage()]);
    }
}
