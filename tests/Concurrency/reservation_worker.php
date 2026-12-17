<?php

/**
 * Worker process for InventoryReservationConcurrencyTest: asks for a
 * reservation in its own transaction. Several workers run at the same time
 * for the same product and warehouse; only the stock quantity can be reserved
 * once.
 *
 * Usage: php reservation_worker.php <organization> <warehouse> <product> <order> <line> <quantity>
 */

declare(strict_types=1);

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Inventory\Application\Reservations\RequestReservation;
use Afree\Inventory\Domain\Reservations\Quantity;
use Afree\Inventory\InventoryServiceProvider;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$app->register(InventoryServiceProvider::class);

$arguments = $_SERVER['argv'] ?? null;
if (! is_array($arguments) || count($arguments) !== 7) {
    throw new RuntimeException('Expected organization, warehouse, product, order, line and quantity.');
}

$organizationId = $arguments[1] ?? null;
$warehouseId = $arguments[2] ?? null;
$productId = $arguments[3] ?? null;
$orderId = $arguments[4] ?? null;
$lineId = $arguments[5] ?? null;
$quantity = $arguments[6] ?? null;

if (! is_string($organizationId) || ! is_string($warehouseId) || ! is_string($productId)
    || ! is_string($orderId) || ! is_string($lineId) || ! is_string($quantity)) {
    throw new RuntimeException('Worker arguments must be strings.');
}

$app->make(OrganizationContext::class)->set($organizationId);

/** @var RequestReservation $requestReservation */
$requestReservation = $app->make(RequestReservation::class);
$reservation = $requestReservation(
    salesOrderId: $orderId,
    salesOrderLineId: $lineId,
    productId: $productId,
    warehouseId: $warehouseId,
    quantity: Quantity::fromDecimal($quantity),
);

echo $reservation->status->value;
