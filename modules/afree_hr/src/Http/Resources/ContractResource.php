<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

final class ContractResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'type' => $this->type->value,
            'starts_on' => $this->starts_on?->toDateString(),
            'ends_on' => $this->ends_on?->toDateString(),
            'status' => $this->status->value,
            'currency' => $this->currency,
            // Le salaire n'est visible qu'avec hr.salary.read.
            'base_salary' => $this->when(Gate::allows('hr.salary.read'), fn () => (string) $this->base_salary),
        ];
    }
}
