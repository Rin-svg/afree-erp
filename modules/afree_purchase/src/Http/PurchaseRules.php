<?php

declare(strict_types=1);

namespace Afree\Purchase\Http;

use Afree\Purchase\Domain\PurchaseOrderStatus;
use Illuminate\Validation\Rule;

/**
 * Input validation shared by the API and the web screens. Only the shape of
 * the data is checked here; business rules live in the use cases.
 */
final class PurchaseRules
{
    /** @return array<string, list<mixed>> */
    public static function orderCreate(): array
    {
        return [
            'supplier_id' => ['required', 'uuid'],
            'expected_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'currency' => ['sometimes', 'nullable', 'string', 'regex:/^[A-Za-z]{3}$/'],
            'lines' => ['sometimes', 'array', 'max:100'],
            'lines.*.product_id' => ['required', 'uuid'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_price' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
        ];
    }

    /** @return array<string, list<mixed>> */
    public static function orderUpdate(): array
    {
        return [
            'supplier_id' => ['sometimes', 'required', 'uuid'],
            'expected_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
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
        ];
    }

    /** @return array<string, list<mixed>> */
    public static function lineUpdate(): array
    {
        return [
            'product_id' => ['sometimes', 'required', 'uuid'],
            'quantity' => ['sometimes', 'numeric', 'gt:0'],
            'unit_price' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
        ];
    }

    /** @return array<string, list<mixed>> */
    public static function receipt(): array
    {
        return [
            'received_at' => ['sometimes', 'nullable', 'date'],
            'note' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.order_line_id' => ['required', 'uuid'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
        ];
    }

    /** @return list<mixed> */
    public static function statusFilter(): array
    {
        return ['sometimes', 'nullable', 'string', Rule::in(PurchaseOrderStatus::values())];
    }
}
