<?php

declare(strict_types=1);

namespace Afree\Billing\Http;

use Afree\Billing\Domain\BillingOrderStatus;
use Illuminate\Validation\Rule;

/**
 * Input validation shared by the API and the web screens. Only the shape of
 * the data is checked here; business rules live in the use cases.
 */
final class BillingRules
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

    /** @return array<string, list<mixed>> */
    public static function invoiceCreate(): array
    {
        return [
            'source_type' => ['required', 'string', Rule::in(['customer', 'supplier'])],
            'source_order_id' => ['required', 'uuid'],
            'quantity_basis' => ['sometimes', 'string', Rule::in(['delivered', 'ordered'])],
            'due_on' => ['required', 'date_format:Y-m-d'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, list<mixed>> */
    public static function invoicePayment(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:999999999999.99'],
            'method' => ['required', 'string', Rule::in(['cash', 'bank_transfer', 'mobile_money', 'cheque', 'other'])],
            'received_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'reference' => ['sometimes', 'nullable', 'string', 'max:120'],
        ];
    }

    /** @return list<mixed> */
    public static function statusFilter(): array
    {
        return ['sometimes', 'nullable', 'string', Rule::in(BillingOrderStatus::values())];
    }
}
