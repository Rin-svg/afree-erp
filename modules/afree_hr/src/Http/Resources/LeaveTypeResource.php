<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class LeaveTypeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'days_per_year' => $this->days_per_year,
            'is_paid' => $this->is_paid,
            'requires_approval' => $this->requires_approval,
        ];
    }
}
