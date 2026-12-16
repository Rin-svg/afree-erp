<?php

declare(strict_types=1);

namespace Afree\Sales\Http;

use Afree\Sales\Domain\SalesOrderStatus;
use Afree\Sales\Domain\SalesQuoteStatus;
use Illuminate\Validation\Rule;

/**
 * Input validation shared by the API and the web screens. Only the shape of
 * the data is checked here; business rules live in the use cases.
 */
final class SalesRules
{
    /** @return array<string, list<mixed>> */
    public static function quoteCreate(): array
    {
        return [
            'customer_id' => ['required', 'uuid'],
            'currency' => ['sometimes', 'nullable', 'string', 'regex:/^[A-Za-z]{3}$/'],
            'valid_until' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'lines' => ['sometimes', 'array', 'max:100'],
            'lines.*.product_id' => ['required', 'uuid'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_price' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
        ];
    }

    /** @return array<string, list<mixed>> */
    public static function headerUpdate(): array
    {
        return [
            'customer_id' => ['sometimes', 'required', 'uuid'],
            'valid_until' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'expected_delivery_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, list<mixed>> */
    public static function lineCreate(): array
    {
        return [
            'product_id' => ['required', 'uuid'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_price' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'warehouse_id' => ['sometimes', 'nullable', 'uuid'],
        ];
    }

    /** @return array<string, list<mixed>> */
    public static function lineUpdate(): array
    {
        return [
            'product_id' => ['sometimes', 'required', 'uuid'],
            'quantity' => ['sometimes', 'numeric', 'gt:0'],
            'unit_price' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'warehouse_id' => ['sometimes', 'nullable', 'uuid'],
        ];
    }

    /** @return array<string, list<mixed>> */
    public static function orderCreate(): array
    {
        return [
            ...self::quoteCreate(),
            'customer_id' => ['required', 'uuid'],
            'expected_delivery_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'lines.*.warehouse_id' => ['sometimes', 'nullable', 'uuid'],
        ];
    }

    /** @return array<string, list<mixed>> */
    public static function orderUpdate(): array
    {
        return [
            'customer_id' => ['sometimes', 'required', 'uuid'],
            'expected_delivery_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, list<mixed>> */
    public static function convert(): array
    {
        return [
            'expected_delivery_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'warehouse_id' => ['sometimes', 'nullable', 'uuid'],
        ];
    }

    /** @return array<string, list<mixed>> */
    public static function delivery(): array
    {
        return [
            'delivered_at' => ['sometimes', 'nullable', 'date'],
            'note' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.order_line_id' => ['required', 'uuid'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
        ];
    }

    /** @return list<mixed> */
    public static function quoteStatusFilter(): array
    {
        return ['sometimes', 'nullable', 'string', Rule::in(SalesQuoteStatus::values())];
    }

    /** @return list<mixed> */
    public static function orderStatusFilter(): array
    {
        return ['sometimes', 'nullable', 'string', Rule::in(SalesOrderStatus::values())];
    }
}
