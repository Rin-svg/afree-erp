<?php

declare(strict_types=1);

namespace Afree\Sales\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Catalog\Contracts\Services\ProductQuery;
use Afree\Inventory\Contracts\WarehouseDirectory;
use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Sales\Application\AddOrderLine;
use Afree\Sales\Application\CancelOrder;
use Afree\Sales\Application\CreateOrder;
use Afree\Sales\Application\GetOrder;
use Afree\Sales\Application\ListOrders;
use Afree\Sales\Application\RecordDelivery;
use Afree\Sales\Application\RemoveOrderLine;
use Afree\Sales\Application\SalesAmounts;
use Afree\Sales\Application\SalesFormOptions;
use Afree\Sales\Application\SalesRecords;
use Afree\Sales\Application\UpdateOrder;
use Afree\Sales\Application\UpdateOrderLine;
use Afree\Sales\Application\ValidateOrder;
use Afree\Sales\Domain\SalesConflict;
use Afree\Sales\Domain\SalesInvalid;
use Afree\Sales\Domain\SalesNotFound;
use Afree\Sales\Http\SalesRules;
use Afree\Sales\Http\Web\Concerns\HandlesSalesWeb;
use Afree\Sales\Infrastructure\SalesOrderLine;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Web screens for sales orders, their lines and their deliveries. Thin
 * controller: validation and view mapping only, business rules live in the
 * use cases.
 */
final class OrderWebController
{
    use HandlesSalesWeb;

    public function index(
        Request $request,
        ListOrders $listOrders,
        Navigation $navigation,
        Authorizer $authorizer,
    ): View {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => SalesRules::orderStatusFilter(),
        ]);

        $filters = [
            'q' => is_string($input['q'] ?? null) ? $input['q'] : null,
            'status' => is_string($input['status'] ?? null) ? $input['status'] : null,
        ];

        $orders = $listOrders([...$filters, 'per_page' => 25])->withQueryString();

        /** @var view-string $view */
        $view = 'sales::orders.index';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'orders' => $orders,
            'filters' => $filters,
        ]);
    }

    public function create(
        Request $request,
        Navigation $navigation,
        Authorizer $authorizer,
        SalesAmounts $amounts,
        SalesFormOptions $options,
    ): View {
        /** @var view-string $view */
        $view = 'sales::orders.create';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'order' => null,
            'defaultCurrency' => $amounts->defaultCurrency(),
            'customers' => $options->customers(),
            'currencies' => $options->currencies($amounts->defaultCurrency()),
        ]);
    }

    public function store(Request $request, CreateOrder $createOrder): RedirectResponse
    {
        $rules = SalesRules::orderCreate();
        unset(
            $rules['lines'],
            $rules['lines.*.product_id'],
            $rules['lines.*.quantity'],
            $rules['lines.*.unit_price'],
            $rules['lines.*.warehouse_id'],
        );

        /** @var array<string, mixed> $input */
        $input = $request->validate($rules);

        try {
            $order = $createOrder($input);
        } catch (SalesConflict|SalesInvalid $e) {
            return $this->failure($e);
        }

        return redirect()
            ->route('sales.orders.show', ['order' => $order->id])
            ->with('status', __('sales::ui.messages.order_created'));
    }

    public function show(
        Request $request,
        string $order,
        GetOrder $getOrder,
        SalesRecords $records,
        SalesFormOptions $options,
        Navigation $navigation,
        Authorizer $authorizer,
        ProductQuery $products,
        ?WarehouseDirectory $warehouses = null,
    ): View {
        try {
            $found = $getOrder($order);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        $lines = $records->orderLines($found);
        $abilities = $this->abilities($request, $authorizer);

        /** @var view-string $view */
        $view = 'sales::orders.show';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $abilities,
            'order' => $found,
            'lines' => $lines,
            'deliverableLines' => $lines->filter(static fn (SalesOrderLine $line): bool => ! $line->isFullyDelivered())->values(),
            'deliveries' => $abilities['deliveries_read'] ? $records->deliveries($found) : collect(),
            'products' => $options->products(),
            'warehouses' => $warehouses?->all() ?? [],
        ]);
    }

    public function edit(
        Request $request,
        string $order,
        GetOrder $getOrder,
        SalesFormOptions $options,
        Navigation $navigation,
        Authorizer $authorizer,
        PartnerDirectory $partners,
    ): View|RedirectResponse {
        try {
            $found = $getOrder($order);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        if (! $found->statusEnum()->isEditable()) {
            return redirect()
                ->route('sales.orders.show', ['order' => $found->id])
                ->withErrors(['sales' => __('sales::ui.messages.order_read_only')]);
        }

        /** @var view-string $view */
        $view = 'sales::orders.edit';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'order' => $found,
            'defaultCurrency' => $found->currency,
            'customers' => $options->customers($found->customer_id),
            'currencies' => $options->currencies($found->currency),
        ]);
    }

    public function update(Request $request, string $order, UpdateOrder $updateOrder): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(SalesRules::orderUpdate());

        try {
            $updateOrder($order, $input);
        } catch (SalesConflict|SalesInvalid $e) {
            return $this->failure($e);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('sales.orders.show', ['order' => $order])
            ->with('status', __('sales::ui.messages.order_updated'));
    }

    public function storeLine(Request $request, string $order, AddOrderLine $addLine): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(SalesRules::lineCreate());

        try {
            $addLine($order, $input);
        } catch (SalesConflict|SalesInvalid $e) {
            return $this->failure($e);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('sales.orders.show', ['order' => $order])
            ->with('status', __('sales::ui.messages.order_line_added'));
    }

    public function updateLine(Request $request, string $order, string $line, UpdateOrderLine $updateLine): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(SalesRules::lineUpdate());

        try {
            $updateLine($order, $line, $input);
        } catch (SalesConflict|SalesInvalid $e) {
            return $this->failure($e);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('sales.orders.show', ['order' => $order])
            ->with('status', __('sales::ui.messages.order_line_updated'));
    }

    public function destroyLine(Request $request, string $order, string $line, RemoveOrderLine $removeLine): RedirectResponse
    {
        try {
            $removeLine($order, $line);
        } catch (SalesConflict|SalesInvalid $e) {
            return $this->failure($e);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('sales.orders.show', ['order' => $order])
            ->with('status', __('sales::ui.messages.order_line_removed'));
    }

    public function validateOrder(Request $request, string $order, ValidateOrder $validateOrder): RedirectResponse
    {
        try {
            $validateOrder($order);
        } catch (SalesConflict|SalesInvalid $e) {
            return $this->failure($e);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('sales.orders.show', ['order' => $order])
            ->with('status', __('sales::ui.messages.order_validated'));
    }

    public function cancel(Request $request, string $order, CancelOrder $cancelOrder): RedirectResponse
    {
        /** @var array{reason?: string|null} $input */
        $input = $request->validate(['reason' => ['sometimes', 'nullable', 'string', 'max:500']]);

        try {
            $cancelOrder($order, $input['reason'] ?? null);
        } catch (SalesConflict|SalesInvalid $e) {
            return $this->failure($e);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('sales.orders.show', ['order' => $order])
            ->with('status', __('sales::ui.messages.order_cancelled'));
    }

    public function storeDelivery(Request $request, string $order, RecordDelivery $recordDelivery): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(SalesRules::delivery());

        try {
            $recordDelivery($order, $input);
        } catch (SalesConflict|SalesInvalid $e) {
            return $this->failure($e);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('sales.orders.show', ['order' => $order])
            ->with('status', __('sales::ui.messages.delivery_recorded'));
    }
}
