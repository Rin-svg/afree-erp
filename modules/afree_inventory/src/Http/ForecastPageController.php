<?php

declare(strict_types=1);

namespace Afree\Inventory\Http;

use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Inventory\Application\Forecast\StockForecast;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Écran web du stock prévisionnel : commandé, acheté, disponible, seuil. */
final class ForecastPageController
{
    public function index(Request $request, Navigation $navigation, StockForecast $forecast): View
    {
        $user = $request->user();

        if ($user === null) {
            throw new AuthenticationException;
        }

        /** @var view-string $view */
        $view = 'afree_inventory::forecast';

        return view($view, [
            'navigation' => $navigation->for($user),
            'rows' => $forecast->all(),
        ]);
    }
}
