<?php

declare(strict_types=1);

namespace Afree\Inventory\Http\Controllers;

use Afree\Inventory\Application\Movements\RecordStockMovement;
use Afree\Inventory\Domain\MovementType;
use Afree\Inventory\Http\Requests\RecordMovementRequest;
use Illuminate\Http\JsonResponse;

final class MovementController
{
    public function store(RecordMovementRequest $request, RecordStockMovement $record): JsonResponse
    {
        $movement = $record->handle(
            productId: $request->string('product_id')->toString(),
            warehouseId: $request->string('warehouse_id')->toString(),
            type: MovementType::from($request->string('type')->toString()),
            quantity: $request->string('quantity')->toString(),
            sourceType: $request->input('source_type'),
            sourceId: $request->input('source_id'),
            userId: $request->user()?->getAuthIdentifier(),
        );

        return response()->json([
            'data' => [
                'id' => $movement->getKey(),
                'type' => $movement->type,
                'quantity_delta' => $movement->quantity_delta,
            ],
        ], 201);
    }
}
