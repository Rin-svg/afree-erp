<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class EmployeeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'user_id' => $this->user_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'department_id' => $this->department_id,
            'manager_id' => $this->manager_id,
            'job_position' => $this->whenLoaded('jobPosition', fn () => $this->jobPosition?->title),
            'hired_on' => $this->hired_on?->toDateString(),
            'terminated_on' => $this->terminated_on?->toDateString(),
            'status' => $this->status->value,
        ];
    }
}
