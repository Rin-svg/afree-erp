<?php

declare(strict_types=1);

namespace Afree\Inventory\Http;

use Afree\Inventory\Application\Forecast\StockForecast;
use Illuminate\Contracts\View\View;

/** Écran web du stock prévisionnel : commandé, acheté, disponible, seuil. */
final class ForecastPageController
{
    public function index(StockForecast $forecast): View
    {
        return view('afree_inventory::forecast', [
            'rows' => $forecast->all(),
        ]);
    }
}
