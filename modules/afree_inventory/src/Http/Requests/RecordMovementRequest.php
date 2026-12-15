<?php

declare(strict_types=1);

namespace Afree\Inventory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RecordMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'uuid'],
            'warehouse_id' => ['required', 'uuid'],
            'type' => ['required', Rule::in(['in', 'out'])],
            'quantity' => ['required', 'regex:/^\d+(\.\d{1,3})?$/'],
            'source_type' => ['nullable', 'string', 'max:64'],
            'source_id' => ['nullable', 'uuid'],
        ];
    }
}
