<?php

declare(strict_types=1);

namespace Afree\Inventory\Http;

use Afree\Inventory\Application\Adjustments\CancelAdjustment;
use Afree\Inventory\Application\Adjustments\CreateAdjustment;
use Afree\Inventory\Application\Adjustments\ValidateAdjustment;
use Afree\Inventory\Infrastructure\Models\Adjustment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Thin controller: validation and HTTP mapping only, the rules live in the
 * use cases.
 */
final class AdjustmentController
{
    use MapsInventoryErrors;

    public function index(Request $request): JsonResponse
    {
        /** @var array{status?: string, warehouse_id?: string} $filters */
        $filters = $request->validate([
            'status' => ['sometimes', 'in:draft,validated,cancelled'],
            'warehouse_id' => ['sometimes', 'uuid'],
        ]);

        $adjustments = Adjustment::query()
            ->with('lines')
            ->when(isset($filters['status']), static fn ($query) => $query->where('status', $filters['status']))
            ->when(isset($filters['warehouse_id']), static fn ($query) => $query->where('warehouse_id', $filters['warehouse_id']))
            ->latest()
            ->get();

        return new JsonResponse([
            'data' => $adjustments->map(static fn (Adjustment $adjustment): array => $adjustment->toApiArray())->all(),
        ]);
    }

    public function show(string $adjustment): JsonResponse
    {
        /** @var Adjustment $found */
        $found = Adjustment::query()->with('lines')->findOrFail($adjustment);

        return new JsonResponse(['data' => $found->toApiArray()]);
    }

    public function store(Request $request, CreateAdjustment $createAdjustment): JsonResponse
    {
        /** @var array{warehouse_id: string, reason?: string|null, lines: list<array{product_id: string, counted_quantity: string|int|float}>} $input */
        $input = $request->validate([
            'warehouse_id' => ['required', 'uuid'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1', 'max:500'],
            'lines.*.product_id' => ['required', 'uuid', 'distinct'],
            'lines.*.counted_quantity' => ['required', 'regex:/^\d+(\.\d{1,3})?$/'],
        ]);

        $adjustment = $createAdjustment($input, $this->userId($request));

        return new JsonResponse(['data' => $adjustment->toApiArray()], 201);
    }

    public function validateAdjustment(string $adjustment, Request $request, ValidateAdjustment $validateAdjustment): JsonResponse
    {
        $validated = $this->mapErrors(fn (): Adjustment => $validateAdjustment($adjustment, $this->userId($request)));

        return new JsonResponse(['data' => $validated->toApiArray()]);
    }

    public function cancel(string $adjustment, CancelAdjustment $cancelAdjustment): JsonResponse
    {
        $cancelled = $this->mapErrors(static fn (): Adjustment => $cancelAdjustment($adjustment));

        return new JsonResponse(['data' => $cancelled->toApiArray()]);
    }

    private function userId(Request $request): ?string
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id === null ? null : (string) $id;
    }
}
