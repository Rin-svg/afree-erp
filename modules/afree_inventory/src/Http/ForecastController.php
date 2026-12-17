<?php

declare(strict_types=1);

namespace Afree\Inventory\Http;

use Afree\Inventory\Application\Forecast\StockForecast;
use Illuminate\Http\JsonResponse;

/** API du stock prévisionnel : GET /api/v1/inventory/forecast */
final class ForecastController
{
    public function index(StockForecast $forecast): JsonResponse
    {
        return response()->json(['data' => $forecast->all()]);
    }
}
