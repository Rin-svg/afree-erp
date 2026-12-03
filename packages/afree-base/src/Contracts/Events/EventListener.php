<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Events;

/**
 * A module listener for integration events.
 *
 * Declare it in module.json, not with Event::listen():
 *
 *     "events": {"subscribes": {"sales.order_confirmed.v1": ["Afree\\Inventory\\Listeners\\ReserveStock"]}}
 *
 * The outbox relay only calls listeners of modules that are active at
 * delivery time, inside the delivery transaction. Delivery is at least once:
 * wrap side effects in Idempotency::once().
 */
interface EventListener
{
    public function handle(EventEnvelope $event): void;
}
