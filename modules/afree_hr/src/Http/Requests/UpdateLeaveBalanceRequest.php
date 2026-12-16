<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateLeaveBalanceRequest extends FormRequest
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
            'allocated' => ['required', 'numeric', 'min:0', 'max:365'],
        ];
    }
}
