<?php

declare(strict_types=1);

namespace Afree\Sales\Http;

use Afree\Sales\Application\AcceptQuote;
use Afree\Sales\Application\AddQuoteLine;
use Afree\Sales\Application\CancelQuote;
use Afree\Sales\Application\ConvertQuoteToOrder;
use Afree\Sales\Application\CreateQuote;
use Afree\Sales\Application\GetQuote;
use Afree\Sales\Application\ListQuotes;
use Afree\Sales\Application\RejectQuote;
use Afree\Sales\Application\RemoveQuoteLine;
use Afree\Sales\Application\SalesRecords;
use Afree\Sales\Application\SendQuote;
use Afree\Sales\Application\UpdateQuote;
use Afree\Sales\Application\UpdateQuoteLine;
use Afree\Sales\Infrastructure\Quote;
use Afree\Sales\Infrastructure\QuoteLine;
use Afree\Sales\Infrastructure\SalesOrder;
use Afree\Sales\Infrastructure\SalesOrderLine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Thin controller: validation and HTTP mapping only, the rules live in the
 * use cases.
 */
final class QuoteController
{
    use MapsSalesErrors;

    public function index(Request $request, ListQuotes $listQuotes): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'status' => SalesRules::quoteStatusFilter(),
            'customer_id' => ['sometimes', 'uuid'],
            'q' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $listQuotes([
            'status' => is_string($input['status'] ?? null) ? $input['status'] : null,
            'customer_id' => is_string($input['customer_id'] ?? null) ? $input['customer_id'] : null,
            'q' => is_string($input['q'] ?? null) ? $input['q'] : null,
            'per_page' => is_numeric($input['per_page'] ?? null) ? (int) $input['per_page'] : null,
        ]);

        /** @var list<Quote> $quotes */
        $quotes = $page->items();

        return new JsonResponse([
            'data' => array_map(static fn (Quote $quote): array => $quote->toApiArray(), $quotes),
            'meta' => $this->pageMeta($page),
        ]);
    }

    public function store(Request $request, CreateQuote $createQuote): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(SalesRules::quoteCreate());
        $quote = $this->mapErrors(static fn (): Quote => $createQuote($input));

        return new JsonResponse(['data' => $quote->toApiArray()], 201);
    }

    public function show(string $quote, GetQuote $getQuote, SalesRecords $records): JsonResponse
    {
        $found = $this->mapErrors(static fn (): Quote => $getQuote($quote));

        return new JsonResponse(['data' => [
            ...$found->toApiArray(),
            'lines' => $records->quoteLines($found)->map(static fn (QuoteLine $line): array => $line->toApiArray())->all(),
        ]]);
    }

    public function update(string $quote, Request $request, UpdateQuote $updateQuote): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(SalesRules::headerUpdate());
        $updated = $this->mapErrors(static fn (): Quote => $updateQuote($quote, $input));

        return new JsonResponse(['data' => $updated->toApiArray()]);
    }

    public function storeLine(string $quote, Request $request, AddQuoteLine $addLine): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(SalesRules::lineCreate());
        $line = $this->mapErrors(static fn (): QuoteLine => $addLine($quote, $input));

        return new JsonResponse(['data' => $line->toApiArray()], 201);
    }

    public function updateLine(string $quote, string $line, Request $request, UpdateQuoteLine $updateLine): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(SalesRules::lineUpdate());
        $updated = $this->mapErrors(static fn (): QuoteLine => $updateLine($quote, $line, $input));

        return new JsonResponse(['data' => $updated->toApiArray()]);
    }

    public function destroyLine(string $quote, string $line, RemoveQuoteLine $removeLine): Response
    {
        $this->mapErrors(static function () use ($removeLine, $quote, $line): bool {
            $removeLine($quote, $line);

            return true;
        });

        return response()->noContent();
    }

    public function send(string $quote, SendQuote $sendQuote): JsonResponse
    {
        $sent = $this->mapErrors(static fn (): Quote => $sendQuote($quote));

        return new JsonResponse(['data' => $sent->toApiArray()]);
    }

    public function accept(string $quote, AcceptQuote $acceptQuote): JsonResponse
    {
        $accepted = $this->mapErrors(static fn (): Quote => $acceptQuote($quote));

        return new JsonResponse(['data' => $accepted->toApiArray()]);
    }

    public function reject(string $quote, Request $request, RejectQuote $rejectQuote): JsonResponse
    {
        /** @var array{reason?: string|null} $input */
        $input = $request->validate(['reason' => ['sometimes', 'nullable', 'string', 'max:500']]);
        $rejected = $this->mapErrors(static fn (): Quote => $rejectQuote($quote, $input['reason'] ?? null));

        return new JsonResponse(['data' => $rejected->toApiArray()]);
    }

    public function cancel(string $quote, Request $request, CancelQuote $cancelQuote): JsonResponse
    {
        /** @var array{reason?: string|null} $input */
        $input = $request->validate(['reason' => ['sometimes', 'nullable', 'string', 'max:500']]);
        $cancelled = $this->mapErrors(static fn (): Quote => $cancelQuote($quote, $input['reason'] ?? null));

        return new JsonResponse(['data' => $cancelled->toApiArray()]);
    }

    public function convert(string $quote, Request $request, ConvertQuoteToOrder $convertQuote, SalesRecords $records): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(SalesRules::convert());
        $order = $this->mapErrors(static fn (): SalesOrder => $convertQuote($quote, $input));

        return new JsonResponse(['data' => [
            ...$order->toApiArray(),
            'lines' => $records->orderLines($order)->map(static fn (SalesOrderLine $line): array => $line->toApiArray())->all(),
        ]], 201);
    }
}
