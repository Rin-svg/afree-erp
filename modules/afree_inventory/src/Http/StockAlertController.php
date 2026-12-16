<?php

declare(strict_types=1);

namespace Afree\Inventory\Http;

use Afree\Inventory\Application\Alerts\RemoveStockThreshold;
use Afree\Inventory\Application\Alerts\SetStockThreshold;
use Afree\Inventory\Infrastructure\Models\StockThreshold;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Thin controller: validation and HTTP mapping only, the rules live in the
 * use cases.
 */
final class StockAlertController
{
    public function thresholds(Request $request): JsonResponse
    {
        /** @var array{warehouse_id?: string} $filters */
        $filters = $request->validate(['warehouse_id' => ['sometimes', 'uuid']]);

        return $this->listing(StockThreshold::query()
            ->when(isset($filters['warehouse_id']), static fn ($query) => $query->where('warehouse_id', $filters['warehouse_id'])));
    }

    /** Products currently under their minimum. */
    public function alerts(): JsonResponse
    {
        return $this->listing(StockThreshold::query()->where('is_below', true));
    }

    public function store(Request $request, SetStockThreshold $setStockThreshold): JsonResponse
    {
        /** @var array{warehouse_id: string, product_id: string, minimum_quantity: string|int|float} $input */
        $input = $request->validate([
            'warehouse_id' => ['required', 'uuid'],
            'product_id' => ['required', 'uuid'],
            'minimum_quantity' => ['required', 'regex:/^\d+(\.\d{1,3})?$/'],
        ]);

        $threshold = $setStockThreshold($input['warehouse_id'], $input['product_id'], (string) $input['minimum_quantity']);

        return new JsonResponse(['data' => $threshold->toApiArray()], $threshold->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(string $threshold, RemoveStockThreshold $removeStockThreshold): JsonResponse
    {
        $removeStockThreshold($threshold);

        return new JsonResponse(null, 204);
    }

    /** @param Builder<StockThreshold> $query */
    private function listing($query): JsonResponse
    {
        $thresholds = $query->orderBy('warehouse_id')->orderBy('product_id')->get();

        return new JsonResponse([
            'data' => $thresholds->map(static fn (StockThreshold $threshold): array => $threshold->toApiArray())->all(),
        ]);
    }
}
