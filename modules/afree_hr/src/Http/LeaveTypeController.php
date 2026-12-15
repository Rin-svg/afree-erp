<?php

declare(strict_types=1);

namespace Afree\Hr\Http;

use Afree\Hr\Application\Leaves\SaveLeaveType;
use Afree\Hr\Infrastructure\LeaveType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class LeaveTypeController
{
    use MapsHrErrors;

    public function index(): JsonResponse
    {
        return new JsonResponse([
            'data' => LeaveType::query()->orderBy('code')->get()
                ->map(static fn (LeaveType $leaveType): array => $leaveType->toApiArray())->all(),
        ]);
    }

    public function store(Request $request, SaveLeaveType $saveLeaveType): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(required: true));
        $leaveType = $this->mapErrors(static fn (): LeaveType => $saveLeaveType->create($input));

        return new JsonResponse(['data' => $leaveType->toApiArray()], 201);
    }

    public function update(string $leaveType, Request $request, SaveLeaveType $saveLeaveType): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(required: false));
        $updated = $this->mapErrors(static fn (): LeaveType => $saveLeaveType->update($leaveType, $input));

        return new JsonResponse(['data' => $updated->toApiArray()]);
    }

    /** @return array<string, list<string>> */
    private function rules(bool $required): array
    {
        $mandatory = $required ? ['required'] : ['sometimes', 'required'];

        return [
            'code' => [...$mandatory, 'string', 'regex:/^[A-Za-z][A-Za-z0-9_]{1,31}$/'],
            'name' => [...$mandatory, 'string', 'max:120'],
            'is_paid' => ['sometimes', 'boolean'],
            'annual_allowance' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:366'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
