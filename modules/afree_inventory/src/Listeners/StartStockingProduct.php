<?php

declare(strict_types=1);

namespace Afree\Inventory\Listeners;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventListener;
use Afree\Base\Contracts\Events\Idempotency;
use Afree\Catalog\Contracts\Dto\ProductSummary;
use Afree\Catalog\Contracts\Events\ProductCreated;
use Afree\Inventory\Contracts\Services\StockReceiver;

/**
 * Démarre le suivi de stock quand le catalogue crée un produit stockable.
 * Déclaré dans module.json (events.subscribes) et idempotent : un message livré deux fois
 * ne démarre le suivi qu'une fois.
 */
final class StartStockingProduct implements EventListener
{
    public const string CONSUMER_NAME = 'inventory.start_stocking_product';

    public function __construct(
        private readonly Idempotency $idempotency,
        private readonly StockReceiver $stockReceiver,
    ) {}

    public function handle(EventEnvelope $event): void
    {
        $product = ProductCreated::fromPayload($event->payload);

        if ($product->type !== ProductSummary::TYPE_STORABLE) {
            return;
        }

        $this->idempotency->once(self::CONSUMER_NAME, $event->messageId, function () use ($product): void {
            $this->stockReceiver->startTracking($product->productId);
        });
    }
}
