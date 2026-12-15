<?php

declare(strict_types=1);

namespace Afree\Inventory\Http\Controllers;

use Afree\Inventory\Infrastructure\Models\StockLevel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class StockController
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['product' => ['nullable', 'uuid']]);

        $page = StockLevel::query()
            ->select(['product_id', 'warehouse_id', 'quantity_on_hand', 'quantity_reserved'])
            ->selectRaw('(quantity_on_hand - quantity_reserved) as quantity_available')
            ->when($request->query('product'), fn ($q, $p) => $q->where('product_id', $p))
            ->orderBy('product_id')
            ->paginate(25);

        return response()->json([
            'data' => $page->items(),
            'meta' => [
                'page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ]);
    }
}
