<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreJobPositionRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:150'],
            'department_id' => ['nullable', 'uuid'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
