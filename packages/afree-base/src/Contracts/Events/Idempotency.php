<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Events;

/**
 * Makes a consumer idempotent: the callback runs at most once per
 * (consumer, message id), even if the message is delivered again or by two
 * workers at the same time.
 *
 * The "processed" mark and the callback writes share one transaction: if the
 * callback fails, nothing is recorded and the next delivery runs it again.
 *
 *     public function handle(EventEnvelope $event): void
 *     {
 *         $this->idempotency->once('inventory.reserve_stock', $event->messageId, function () use ($event): void {
 *             // apply the effect
 *         });
 *     }
 */
interface Idempotency
{
    public const string CONSUMER_PATTERN = '/^[a-z][a-z0-9_.:-]{2,127}$/';

    /**
     * @param  callable(): void  $callback
     * @return bool true when the callback ran, false for a duplicate
     */
    public function once(string $consumer, string $messageId, callable $callback): bool;
}
