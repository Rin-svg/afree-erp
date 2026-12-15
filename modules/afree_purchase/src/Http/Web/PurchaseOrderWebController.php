<?php

declare(strict_types=1);

namespace Afree\Purchase\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Purchase\Application\AddPurchaseOrderLine;
use Afree\Purchase\Application\ApprovePurchaseOrder;
use Afree\Purchase\Application\CancelPurchaseOrder;
use Afree\Purchase\Application\ClosePurchaseOrder;
use Afree\Purchase\Application\CreatePurchaseOrder;
use Afree\Purchase\Application\GetPurchaseOrder;
use Afree\Purchase\Application\ListPurchaseOrders;
use Afree\Purchase\Application\PurchaseAmounts;
use Afree\Purchase\Application\PurchaseRecords;
use Afree\Purchase\Application\ReceivePurchaseOrder;
use Afree\Purchase\Application\RejectPurchaseOrder;
use Afree\Purchase\Application\RemovePurchaseOrderLine;
use Afree\Purchase\Application\SubmitPurchaseOrder;
use Afree\Purchase\Application\UpdatePurchaseOrder;
use Afree\Purchase\Application\UpdatePurchaseOrderLine;
use Afree\Purchase\Domain\PurchaseConflict;
use Afree\Purchase\Domain\PurchaseInvalid;
use Afree\Purchase\Domain\PurchaseNotFound;
use Afree\Purchase\Http\PurchaseRules;
use Afree\Purchase\Http\Web\Concerns\HandlesPurchaseWeb;
use Afree\Purchase\Infrastructure\PurchaseOrderLine;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Web screens for purchase orders and their receipts. Thin controller:
 * validation and view mapping only, the business rules live in the use cases.
 */
final class PurchaseOrderWebController
{
    use HandlesPurchaseWeb;

    public function index(
        Request $request,
        ListPurchaseOrders $listOrders,
        Navigation $navigation,
        Authorizer $authorizer,
        PartnerDirectory $partners,
    ): View {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => PurchaseRules::statusFilter(),
        ]);

        $filters = [
            'q' => is_string($input['q'] ?? null) ? $input['q'] : null,
            'status' => is_string($input['status'] ?? null) ? $input['status'] : null,
        ];

        $orders = $listOrders([...$filters, 'per_page' => 25])->withQueryString();

        /** @var view-string $view */
        $view = 'purchase::purchase.orders.index';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'orders' => $orders,
            'filters' => $filters,
            'partners' => $this->partners($partners, collect($orders->items())->pluck('supplier_id')),
        ]);
    }

    public function create(
        Request $request,
        Navigation $navigation,
        Authorizer $authorizer,
        PurchaseAmounts $amounts,
    ): View {
        /** @var view-string $view */
        $view = 'purchase::purchase.orders.create';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'order' => null,
            'defaultCurrency' => $amounts->defaultCurrency(),
        ]);
    }

    public function store(Request $request, CreatePurchaseOrder $createOrder): RedirectResponse
    {
        $rules = PurchaseRules::orderCreate();
        unset($rules['lines'], $rules['lines.*.product_id'], $rules['lines.*.quantity'], $rules['lines.*.unit_price']);

        /** @var array<string, mixed> $input */
        $input = $request->validate($rules);

        try {
            $order = $createOrder($input);
        } catch (PurchaseConflict|PurchaseInvalid $e) {
            return $this->failure($e);
        }

        return redirect()
            ->route('purchase.orders.show', ['order' => $order->id])
            ->with('status', __('purchase::ui.messages.order_created'));
    }

    public function show(
        Request $request,
        string $order,
        GetPurchaseOrder $getOrder,
        PurchaseRecords $records,
        Navigation $navigation,
        Authorizer $authorizer,
        PartnerDirectory $partners,
    ): View {
        try {
            $found = $getOrder($order);
        } catch (PurchaseNotFound $e) {
            $this->notFound($e);
        }

        $abilities = $this->abilities($request, $authorizer);
        $lines = $records->lines($found);
        $receipts = $abilities['receipts_read'] ? $records->receipts($found) : collect();
        $hasReceived = $lines->contains(static fn (PurchaseOrderLine $line): bool => bccomp((string) $line->received_quantity, '0', 3) > 0);

        /** @var view-string $view */
        $view = 'purchase::purchase.orders.show';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $abilities,
            'order' => $found,
            'lines' => $lines,
            'receipts' => $receipts,
            'partners' => $this->partners($partners, [$found->supplier_id]),
            'hasReceived' => $hasReceived,
        ]);
    }

    public function edit(
        Request $request,
        string $order,
        GetPurchaseOrder $getOrder,
        Navigation $navigation,
        Authorizer $authorizer,
        PartnerDirectory $partners,
    ): View|RedirectResponse {
        try {
            $found = $getOrder($order);
        } catch (PurchaseNotFound $e) {
            $this->notFound($e);
        }

        if (! $found->statusEnum()->isEditable()) {
            return redirect()
                ->route('purchase.orders.show', ['order' => $found->id])
                ->withErrors(['purchase' => __('purchase::ui.messages.order_read_only')]);
        }

        /** @var view-string $view */
        $view = 'purchase::purchase.orders.edit';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'order' => $found,
            'partners' => $this->partners($partners, [$found->supplier_id]),
            'defaultCurrency' => $found->currency,
        ]);
    }

    public function update(Request $request, string $order, UpdatePurchaseOrder $updateOrder): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(PurchaseRules::orderUpdate());

        try {
            $updateOrder($order, $input);
        } catch (PurchaseConflict|PurchaseInvalid $e) {
            return $this->failure($e);
        } catch (PurchaseNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('purchase.orders.show', ['order' => $order])
            ->with('status', __('purchase::ui.messages.order_updated'));
    }

    public function storeLine(Request $request, string $order, AddPurchaseOrderLine $addLine): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(PurchaseRules::lineCreate());

        try {
            $addLine($order, $input);
        } catch (PurchaseConflict|PurchaseInvalid $e) {
            return $this->failure($e);
        } catch (PurchaseNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('purchase.orders.show', ['order' => $order])
            ->with('status', __('purchase::ui.messages.line_added'));
    }

    public function updateLine(Request $request, string $order, string $line, UpdatePurchaseOrderLine $updateLine): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(PurchaseRules::lineUpdate());

        try {
            $updateLine($order, $line, $input);
        } catch (PurchaseConflict|PurchaseInvalid $e) {
            return $this->failure($e);
        } catch (PurchaseNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('purchase.orders.show', ['order' => $order])
            ->with('status', __('purchase::ui.messages.line_updated'));
    }

    public function destroyLine(Request $request, string $order, string $line, RemovePurchaseOrderLine $removeLine): RedirectResponse
    {
        try {
            $removeLine($order, $line);
        } catch (PurchaseConflict|PurchaseInvalid $e) {
            return $this->failure($e);
        } catch (PurchaseNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('purchase.orders.show', ['order' => $order])
            ->with('status', __('purchase::ui.messages.line_removed'));
    }

    public function submit(Request $request, string $order, SubmitPurchaseOrder $submitOrder): RedirectResponse
    {
        try {
            $submitOrder($order);
        } catch (PurchaseConflict|PurchaseInvalid $e) {
            return $this->failure($e);
        } catch (PurchaseNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('purchase.orders.show', ['order' => $order])
            ->with('status', __('purchase::ui.messages.order_submitted'));
    }

    public function approve(Request $request, string $order, ApprovePurchaseOrder $approveOrder): RedirectResponse
    {
        try {
            $approveOrder($order);
        } catch (PurchaseConflict|PurchaseInvalid $e) {
            return $this->failure($e);
        } catch (PurchaseNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('purchase.orders.show', ['order' => $order])
            ->with('status', __('purchase::ui.messages.order_approved'));
    }

    public function reject(Request $request, string $order, RejectPurchaseOrder $rejectOrder): RedirectResponse
    {
        /** @var array{reason: string} $input */
        $input = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        try {
            $rejectOrder($order, $input['reason']);
        } catch (PurchaseConflict|PurchaseInvalid $e) {
            return $this->failure($e);
        } catch (PurchaseNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('purchase.orders.show', ['order' => $order])
            ->with('status', __('purchase::ui.messages.order_rejected'));
    }

    public function cancel(Request $request, string $order, CancelPurchaseOrder $cancelOrder): RedirectResponse
    {
        /** @var array{reason?: string|null} $input */
        $input = $request->validate(['reason' => ['sometimes', 'nullable', 'string', 'max:500']]);

        try {
            $cancelOrder($order, $input['reason'] ?? null);
        } catch (PurchaseConflict|PurchaseInvalid $e) {
            return $this->failure($e);
        } catch (PurchaseNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('purchase.orders.show', ['order' => $order])
            ->with('status', __('purchase::ui.messages.order_cancelled'));
    }

    public function close(Request $request, string $order, ClosePurchaseOrder $closeOrder): RedirectResponse
    {
        try {
            $closeOrder($order);
        } catch (PurchaseConflict|PurchaseInvalid $e) {
            return $this->failure($e);
        } catch (PurchaseNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('purchase.orders.show', ['order' => $order])
            ->with('status', __('purchase::ui.messages.order_closed'));
    }

    public function storeReceipt(Request $request, string $order, ReceivePurchaseOrder $receiveOrder): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(PurchaseRules::receipt());

        try {
            $receiveOrder($order, $input);
        } catch (PurchaseConflict|PurchaseInvalid $e) {
            return $this->failure($e);
        } catch (PurchaseNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('purchase.orders.show', ['order' => $order])
            ->with('status', __('purchase::ui.messages.receipt_recorded'));
    }
}
