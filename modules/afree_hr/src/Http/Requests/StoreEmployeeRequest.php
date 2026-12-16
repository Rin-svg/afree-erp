<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreEmployeeRequest extends FormRequest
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
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'national_id' => ['nullable', 'string', 'max:60'],
            'birth_on' => ['nullable', 'date', 'before:today'],
            'hired_on' => ['required', 'date'],
            'department_id' => ['nullable', 'uuid'],
            'manager_id' => ['nullable', 'uuid', 'exists:hr_employees,id'],
            'job_position_id' => ['nullable', 'uuid', 'exists:hr_job_positions,id'],
            'user_id' => ['nullable', 'uuid'],
        ];
    }
}
