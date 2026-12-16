<?php

declare(strict_types=1);

namespace Afree\Sales\Http\Web;

use Afree\Sales\Application\ListOrders;
use Afree\Sales\Application\ListQuotes;
use Illuminate\Contracts\View\View;

/**
 * Web overview of the sales module: recent quotes and orders with their
 * status. Management operations go through the REST API.
 */
final class SalesWebController
{
    public function index(ListQuotes $listQuotes, ListOrders $listOrders): View
    {
        /** @var view-string $view */
        $view = 'sales::index';

        return view($view, [
            'quotes' => $listQuotes(['per_page' => 10]),
            'orders' => $listOrders(['per_page' => 10]),
        ]);
    }
}
