<?php

declare(strict_types=1);

namespace Afree\Catalog\Http;

use Afree\Catalog\Domain\ProductType;
use Illuminate\Validation\Rule;

/** Validation rules of a product, shared by the API and the web screens. */
final class ProductValidationRules
{
    public const string MONEY_PATTERN = 'regex:/^(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,2})?$/';

    /** @return array<string, list<mixed>> */
    public static function forCreation(): array
    {
        return [
            'sku' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'type' => ['required', 'string', Rule::in(ProductType::values())],
            'category_id' => ['sometimes', 'nullable', 'uuid'],
            'unit_id' => ['required', 'uuid'],
            'tax_rate_id' => ['required', 'uuid'],
            'sale_price' => ['required', 'string', self::MONEY_PATTERN],
            'cost_price' => ['sometimes', 'nullable', 'string', self::MONEY_PATTERN],
            'currency' => ['sometimes', 'string', 'size:3', 'alpha'],
            'barcode' => ['sometimes', 'nullable', 'string', 'max:64'],
            'parent_product_id' => ['sometimes', 'nullable', 'uuid'],
            'characteristics' => ['sometimes', 'nullable', 'array', 'max:30'],
            'characteristics.*' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, list<mixed>> */
    public static function forUpdate(): array
    {
        $updateRules = [];
        foreach (self::forCreation() as $field => $rules) {
            $updateRules[$field] = $rules[0] === 'required' ? ['sometimes', ...$rules] : $rules;
        }

        return $updateRules;
    }
}
