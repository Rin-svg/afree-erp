<?php

declare(strict_types=1);

namespace Afree\Inventory\Listeners;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventListener;
use Afree\Base\Contracts\Events\Idempotency;
use Afree\Catalog\Contracts\Events\ProductArchived;
use Afree\Inventory\Contracts\Services\StockReceiver;

/**
 * Arrête le suivi de stock quand le catalogue archive un produit.
 * Le stock existant n'est pas effacé : le produit reste consultable, il n'est juste
 * plus proposé à la vente.
 */
final class StopStockingArchivedProduct implements EventListener
{
    public const string CONSUMER_NAME = 'inventory.stop_stocking_archived_product';

    public const string STOP_REASON = 'catalog.product_archived';

    public function __construct(
        private readonly Idempotency $idempotency,
        private readonly StockReceiver $stockReceiver,
    ) {}

    public function handle(EventEnvelope $event): void
    {
        $product = ProductArchived::fromPayload($event->payload);

        $this->idempotency->once(self::CONSUMER_NAME, $event->messageId, function () use ($product): void {
            $this->stockReceiver->stopTracking($product->productId, self::STOP_REASON);
        });
    }
}
