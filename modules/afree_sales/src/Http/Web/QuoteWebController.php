<?php

declare(strict_types=1);

namespace Afree\Sales\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Catalog\Contracts\Services\ProductQuery;
use Afree\Inventory\Contracts\WarehouseDirectory;
use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Sales\Application\AcceptQuote;
use Afree\Sales\Application\AddQuoteLine;
use Afree\Sales\Application\CancelQuote;
use Afree\Sales\Application\ConvertQuoteToOrder;
use Afree\Sales\Application\CreateQuote;
use Afree\Sales\Application\GetQuote;
use Afree\Sales\Application\ListQuotes;
use Afree\Sales\Application\RejectQuote;
use Afree\Sales\Application\RemoveQuoteLine;
use Afree\Sales\Application\SalesAmounts;
use Afree\Sales\Application\SalesFormOptions;
use Afree\Sales\Application\SalesRecords;
use Afree\Sales\Application\SendQuote;
use Afree\Sales\Application\UpdateQuote;
use Afree\Sales\Application\UpdateQuoteLine;
use Afree\Sales\Domain\SalesConflict;
use Afree\Sales\Domain\SalesInvalid;
use Afree\Sales\Domain\SalesNotFound;
use Afree\Sales\Http\SalesRules;
use Afree\Sales\Http\Web\Concerns\HandlesSalesWeb;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Web screens for quotes. Thin controller: validation and view mapping only,
 * the business rules live in the use cases.
 */
final class QuoteWebController
{
    use HandlesSalesWeb;

    public function index(
        Request $request,
        ListQuotes $listQuotes,
        Navigation $navigation,
        Authorizer $authorizer,
    ): View {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => SalesRules::quoteStatusFilter(),
        ]);

        $filters = [
            'q' => is_string($input['q'] ?? null) ? $input['q'] : null,
            'status' => is_string($input['status'] ?? null) ? $input['status'] : null,
        ];

        $quotes = $listQuotes([...$filters, 'per_page' => 25])->withQueryString();

        /** @var view-string $view */
        $view = 'sales::quotes.index';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'quotes' => $quotes,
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
        $view = 'sales::quotes.create';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'quote' => null,
            'defaultCurrency' => $amounts->defaultCurrency(),
            'customers' => $options->customers(),
            'currencies' => $options->currencies($amounts->defaultCurrency()),
        ]);
    }

    public function store(Request $request, CreateQuote $createQuote): RedirectResponse
    {
        $rules = SalesRules::quoteCreate();
        unset($rules['lines'], $rules['lines.*.product_id'], $rules['lines.*.quantity'], $rules['lines.*.unit_price']);

        /** @var array<string, mixed> $input */
        $input = $request->validate($rules);

        try {
            $quote = $createQuote($input);
        } catch (SalesConflict|SalesInvalid $e) {
            return $this->failure($e);
        }

        return redirect()
            ->route('sales.quotes.show', ['quote' => $quote->id])
            ->with('status', __('sales::ui.messages.quote_created'));
    }

    public function show(
        Request $request,
        string $quote,
        GetQuote $getQuote,
        SalesRecords $records,
        SalesFormOptions $options,
        Navigation $navigation,
        Authorizer $authorizer,
        ProductQuery $products,
        ?WarehouseDirectory $warehouses = null,
    ): View {
        try {
            $found = $getQuote($quote);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        /** @var view-string $view */
        $view = 'sales::quotes.show';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'quote' => $found,
            'lines' => $records->quoteLines($found),
            'products' => $options->products(),
            'warehouses' => $warehouses?->all() ?? [],
        ]);
    }

    public function edit(
        Request $request,
        string $quote,
        GetQuote $getQuote,
        SalesFormOptions $options,
        Navigation $navigation,
        Authorizer $authorizer,
        PartnerDirectory $partners,
    ): View|RedirectResponse {
        try {
            $found = $getQuote($quote);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        if (! $found->statusEnum()->isEditable()) {
            return redirect()
                ->route('sales.quotes.show', ['quote' => $found->id])
                ->withErrors(['sales' => __('sales::ui.messages.quote_read_only')]);
        }

        /** @var view-string $view */
        $view = 'sales::quotes.edit';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'quote' => $found,
            'defaultCurrency' => $found->currency,
            'customers' => $options->customers($found->customer_id),
            'currencies' => $options->currencies($found->currency),
        ]);
    }

    public function update(Request $request, string $quote, UpdateQuote $updateQuote): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(SalesRules::headerUpdate());

        try {
            $updateQuote($quote, $input);
        } catch (SalesConflict|SalesInvalid $e) {
            return $this->failure($e);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('sales.quotes.show', ['quote' => $quote])
            ->with('status', __('sales::ui.messages.quote_updated'));
    }

    public function storeLine(Request $request, string $quote, AddQuoteLine $addLine): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(SalesRules::lineCreate());

        try {
            $addLine($quote, $input);
        } catch (SalesConflict|SalesInvalid $e) {
            return $this->failure($e);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('sales.quotes.show', ['quote' => $quote])
            ->with('status', __('sales::ui.messages.quote_line_added'));
    }

    public function updateLine(Request $request, string $quote, string $line, UpdateQuoteLine $updateLine): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(SalesRules::lineUpdate());

        try {
            $updateLine($quote, $line, $input);
        } catch (SalesConflict|SalesInvalid $e) {
            return $this->failure($e);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('sales.quotes.show', ['quote' => $quote])
            ->with('status', __('sales::ui.messages.quote_line_updated'));
    }

    public function destroyLine(Request $request, string $quote, string $line, RemoveQuoteLine $removeLine): RedirectResponse
    {
        try {
            $removeLine($quote, $line);
        } catch (SalesConflict|SalesInvalid $e) {
            return $this->failure($e);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('sales.quotes.show', ['quote' => $quote])
            ->with('status', __('sales::ui.messages.quote_line_removed'));
    }

    public function send(Request $request, string $quote, SendQuote $sendQuote): RedirectResponse
    {
        try {
            $sendQuote($quote);
        } catch (SalesConflict|SalesInvalid $e) {
            return $this->failure($e);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('sales.quotes.show', ['quote' => $quote])
            ->with('status', __('sales::ui.messages.quote_sent'));
    }

    public function accept(Request $request, string $quote, AcceptQuote $acceptQuote): RedirectResponse
    {
        try {
            $acceptQuote($quote);
        } catch (SalesConflict|SalesInvalid $e) {
            return $this->failure($e);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('sales.quotes.show', ['quote' => $quote])
            ->with('status', __('sales::ui.messages.quote_accepted'));
    }

    public function reject(Request $request, string $quote, RejectQuote $rejectQuote): RedirectResponse
    {
        /** @var array{reason?: string|null} $input */
        $input = $request->validate(['reason' => ['sometimes', 'nullable', 'string', 'max:500']]);

        try {
            $rejectQuote($quote, $input['reason'] ?? null);
        } catch (SalesConflict|SalesInvalid $e) {
            return $this->failure($e);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('sales.quotes.show', ['quote' => $quote])
            ->with('status', __('sales::ui.messages.quote_rejected'));
    }

    public function cancel(Request $request, string $quote, CancelQuote $cancelQuote): RedirectResponse
    {
        /** @var array{reason?: string|null} $input */
        $input = $request->validate(['reason' => ['sometimes', 'nullable', 'string', 'max:500']]);

        try {
            $cancelQuote($quote, $input['reason'] ?? null);
        } catch (SalesConflict|SalesInvalid $e) {
            return $this->failure($e);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('sales.quotes.show', ['quote' => $quote])
            ->with('status', __('sales::ui.messages.quote_cancelled'));
    }

    public function convert(Request $request, string $quote, ConvertQuoteToOrder $convertQuote): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(SalesRules::convert());

        try {
            $order = $convertQuote($quote, $input);
        } catch (SalesConflict|SalesInvalid $e) {
            return $this->failure($e);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('sales.orders.show', ['order' => $order->id])
            ->with('status', __('sales::ui.messages.quote_converted'));
    }
}
