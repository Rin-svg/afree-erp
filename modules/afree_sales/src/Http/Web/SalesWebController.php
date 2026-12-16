<?php

declare(strict_types=1);

namespace Afree\Sales\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Sales\Application\ListOrders;
use Afree\Sales\Application\ListQuotes;
use Afree\Sales\Http\Web\Concerns\HandlesSalesWeb;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Web overview of the sales module: recent quotes and orders with their
 * status, plus counters. Management screens live under /sales/quotes and
 * /sales/orders.
 */
final class SalesWebController
{
    use HandlesSalesWeb;

    public function index(
        Request $request,
        ListQuotes $listQuotes,
        ListOrders $listOrders,
        Navigation $navigation,
        Authorizer $authorizer,
    ): View {
        $quotes = $listQuotes(['per_page' => 5]);
        $orders = $listOrders(['per_page' => 5]);

        /** @var view-string $view */
        $view = 'sales::index';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'quotes' => $quotes,
            'orders' => $orders,
        ]);
    }
}
