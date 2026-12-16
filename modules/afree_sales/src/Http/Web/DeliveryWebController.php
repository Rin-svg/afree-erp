<?php

declare(strict_types=1);

namespace Afree\Sales\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Sales\Application\GetDelivery;
use Afree\Sales\Application\SalesRecords;
use Afree\Sales\Domain\SalesNotFound;
use Afree\Sales\Http\Web\Concerns\HandlesSalesWeb;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Web screen for a delivery note and its lines.
 */
final class DeliveryWebController
{
    use HandlesSalesWeb;

    public function show(
        Request $request,
        string $delivery,
        GetDelivery $getDelivery,
        SalesRecords $records,
        Navigation $navigation,
        Authorizer $authorizer,
    ): View {
        try {
            $found = $getDelivery($delivery);
            $order = $records->order($found->order_id);
        } catch (SalesNotFound $e) {
            $this->notFound($e);
        }

        /** @var view-string $view */
        $view = 'sales::deliveries.show';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'delivery' => $found,
            'order' => $order,
            'lines' => $records->deliveryLines($found),
            'orderLines' => $records->orderLines($order)->keyBy('id'),
        ]);
    }
}
