<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreLeaveTypeRequest extends FormRequest
{
    /** La permission est contrôlée dans le cas d'usage (couche Application). */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:32', 'alpha_dash'],
            'name' => ['required', 'string', 'max:120'],
            'days_per_year' => ['required', 'numeric', 'min:0', 'max:365'],
            'is_paid' => ['sometimes', 'boolean'],
            'requires_approval' => ['sometimes', 'boolean'],
        ];
    }
}
