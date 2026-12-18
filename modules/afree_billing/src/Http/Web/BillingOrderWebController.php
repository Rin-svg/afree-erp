<?php

declare(strict_types=1);

namespace Afree\Billing\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Billing\Application\AddBillingOrderLine;
use Afree\Billing\Application\ApproveBillingOrder;
use Afree\Billing\Application\BillingAmounts;
use Afree\Billing\Application\BillingRecords;
use Afree\Billing\Application\CancelBillingOrder;
use Afree\Billing\Application\CloseBillingOrder;
use Afree\Billing\Application\CreateBillingOrder;
use Afree\Billing\Application\GetBillingOrder;
use Afree\Billing\Application\ListBillingOrders;
use Afree\Billing\Application\ReceiveBillingOrder;
use Afree\Billing\Application\RejectBillingOrder;
use Afree\Billing\Application\RemoveBillingOrderLine;
use Afree\Billing\Application\SubmitBillingOrder;
use Afree\Billing\Application\UpdateBillingOrder;
use Afree\Billing\Application\UpdateBillingOrderLine;
use Afree\Billing\Domain\BillingConflict;
use Afree\Billing\Domain\BillingInvalid;
use Afree\Billing\Domain\BillingNotFound;
use Afree\Billing\Http\BillingRules;
use Afree\Billing\Http\Web\Concerns\HandlesBillingWeb;
use Afree\Billing\Infrastructure\BillingInvoice;
use Afree\Billing\Infrastructure\BillingInvoiceLine;
use Afree\Billing\Infrastructure\BillingOrderLine;
use Afree\Partners\Contracts\PartnerDirectory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Web screens for billing orders and their receipts. Thin controller:
 * validation and view mapping only, the business rules live in the use cases.
 */
final class BillingOrderWebController
{
    use HandlesBillingWeb;

    public function index(
        Request $request,
        ListBillingOrders $listOrders,
        Navigation $navigation,
        Authorizer $authorizer,
        PartnerDirectory $partners,
    ): View {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => BillingRules::statusFilter(),
        ]);

        $filters = [
            'q' => is_string($input['q'] ?? null) ? $input['q'] : null,
            'status' => is_string($input['status'] ?? null) ? $input['status'] : null,
        ];

        $orders = $listOrders([...$filters, 'per_page' => 25])->withQueryString();

        /** @var view-string $view */
        $view = 'billing::billing.orders.index';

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
        BillingAmounts $amounts,
    ): View {
        /** @var view-string $view */
        $view = 'billing::billing.orders.create';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'order' => null,
            'defaultCurrency' => $amounts->defaultCurrency(),
        ]);
    }

    public function store(Request $request, CreateBillingOrder $createOrder): RedirectResponse
    {
        $rules = BillingRules::orderCreate();
        unset($rules['lines'], $rules['lines.*.product_id'], $rules['lines.*.quantity'], $rules['lines.*.unit_price']);

        /** @var array<string, mixed> $input */
        $input = $request->validate($rules);

        try {
            $order = $createOrder($input);
        } catch (BillingConflict|BillingInvalid $e) {
            return $this->failure($e);
        }

        return redirect()
            ->route('billing.orders.show', ['order' => $order->id])
            ->with('status', __('billing::ui.messages.order_created'));
    }

    public function show(
        Request $request,
        string $order,
        GetBillingOrder $getOrder,
        BillingRecords $records,
        Navigation $navigation,
        Authorizer $authorizer,
        PartnerDirectory $partners,
    ): View {
        try {
            $found = $getOrder($order);
        } catch (BillingNotFound $e) {
            $this->notFound($e);
        }

        $abilities = $this->abilities($request, $authorizer);
        $lines = $records->lines($found);
        $receipts = $abilities['receipts_read'] ? $records->receipts($found) : collect();
        $hasReceived = $lines->contains(static fn (BillingOrderLine $line): bool => bccomp((string) $line->received_quantity, '0', 3) > 0);
        $hasUnbilledReceived = $lines->contains(static function (BillingOrderLine $line) use ($found): bool {
            $invoiced = BillingInvoiceLine::query()
                ->where('source_line_id', $line->id)
                ->whereIn('invoice_id', BillingInvoice::query()
                    ->where('source_type', 'supplier')
                    ->where('source_order_id', $found->id)
                    ->select('id'))
                ->sum('quantity');

            return bccomp(
                bcsub((string) $line->received_quantity, bcadd((string) $invoiced, '0', 3), 3),
                '0',
                3,
            ) > 0;
        });
        $invoiceForOrder = BillingInvoice::query()
            ->where('source_type', 'supplier')
            ->where('source_order_id', $found->id)
            ->orderByDesc('created_at')
            ->first();

        /** @var view-string $view */
        $view = 'billing::billing.orders.show';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $abilities,
            'order' => $found,
            'lines' => $lines,
            'receipts' => $receipts,
            'partners' => $this->partners($partners, [$found->supplier_id]),
            'hasReceived' => $hasReceived,
            'hasUnbilledReceived' => $hasUnbilledReceived,
            'invoiceForOrder' => $invoiceForOrder,
        ]);
    }

    public function edit(
        Request $request,
        string $order,
        GetBillingOrder $getOrder,
        Navigation $navigation,
        Authorizer $authorizer,
        PartnerDirectory $partners,
    ): View|RedirectResponse {
        try {
            $found = $getOrder($order);
        } catch (BillingNotFound $e) {
            $this->notFound($e);
        }

        if (! $found->statusEnum()->isEditable()) {
            return redirect()
                ->route('billing.orders.show', ['order' => $found->id])
                ->withErrors(['billing' => __('billing::ui.messages.order_read_only')]);
        }

        /** @var view-string $view */
        $view = 'billing::billing.orders.edit';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'order' => $found,
            'partners' => $this->partners($partners, [$found->supplier_id]),
            'defaultCurrency' => $found->currency,
        ]);
    }

    public function update(Request $request, string $order, UpdateBillingOrder $updateOrder): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(BillingRules::orderUpdate());

        try {
            $updateOrder($order, $input);
        } catch (BillingConflict|BillingInvalid $e) {
            return $this->failure($e);
        } catch (BillingNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('billing.orders.show', ['order' => $order])
            ->with('status', __('billing::ui.messages.order_updated'));
    }

    public function storeLine(Request $request, string $order, AddBillingOrderLine $addLine): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(BillingRules::lineCreate());

        try {
            $addLine($order, $input);
        } catch (BillingConflict|BillingInvalid $e) {
            return $this->failure($e);
        } catch (BillingNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('billing.orders.show', ['order' => $order])
            ->with('status', __('billing::ui.messages.line_added'));
    }

    public function updateLine(Request $request, string $order, string $line, UpdateBillingOrderLine $updateLine): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(BillingRules::lineUpdate());

        try {
            $updateLine($order, $line, $input);
        } catch (BillingConflict|BillingInvalid $e) {
            return $this->failure($e);
        } catch (BillingNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('billing.orders.show', ['order' => $order])
            ->with('status', __('billing::ui.messages.line_updated'));
    }

    public function destroyLine(Request $request, string $order, string $line, RemoveBillingOrderLine $removeLine): RedirectResponse
    {
        try {
            $removeLine($order, $line);
        } catch (BillingConflict|BillingInvalid $e) {
            return $this->failure($e);
        } catch (BillingNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('billing.orders.show', ['order' => $order])
            ->with('status', __('billing::ui.messages.line_removed'));
    }

    public function submit(Request $request, string $order, SubmitBillingOrder $submitOrder): RedirectResponse
    {
        try {
            $submitOrder($order);
        } catch (BillingConflict|BillingInvalid $e) {
            return $this->failure($e);
        } catch (BillingNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('billing.orders.show', ['order' => $order])
            ->with('status', __('billing::ui.messages.order_submitted'));
    }

    public function approve(Request $request, string $order, ApproveBillingOrder $approveOrder): RedirectResponse
    {
        try {
            $approveOrder($order);
        } catch (BillingConflict|BillingInvalid $e) {
            return $this->failure($e);
        } catch (BillingNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('billing.orders.show', ['order' => $order])
            ->with('status', __('billing::ui.messages.order_approved'));
    }

    public function reject(Request $request, string $order, RejectBillingOrder $rejectOrder): RedirectResponse
    {
        /** @var array{reason: string} $input */
        $input = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        try {
            $rejectOrder($order, $input['reason']);
        } catch (BillingConflict|BillingInvalid $e) {
            return $this->failure($e);
        } catch (BillingNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('billing.orders.show', ['order' => $order])
            ->with('status', __('billing::ui.messages.order_rejected'));
    }

    public function cancel(Request $request, string $order, CancelBillingOrder $cancelOrder): RedirectResponse
    {
        /** @var array{reason?: string|null} $input */
        $input = $request->validate(['reason' => ['sometimes', 'nullable', 'string', 'max:500']]);

        try {
            $cancelOrder($order, $input['reason'] ?? null);
        } catch (BillingConflict|BillingInvalid $e) {
            return $this->failure($e);
        } catch (BillingNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('billing.orders.show', ['order' => $order])
            ->with('status', __('billing::ui.messages.order_cancelled'));
    }

    public function close(Request $request, string $order, CloseBillingOrder $closeOrder): RedirectResponse
    {
        try {
            $closeOrder($order);
        } catch (BillingConflict|BillingInvalid $e) {
            return $this->failure($e);
        } catch (BillingNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('billing.orders.show', ['order' => $order])
            ->with('status', __('billing::ui.messages.order_closed'));
    }

    public function storeReceipt(Request $request, string $order, ReceiveBillingOrder $receiveOrder): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(BillingRules::receipt());

        try {
            $receiveOrder($order, $input);
        } catch (BillingConflict|BillingInvalid $e) {
            return $this->failure($e);
        } catch (BillingNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('billing.orders.show', ['order' => $order])
            ->with('status', __('billing::ui.messages.receipt_recorded'));
    }
}
