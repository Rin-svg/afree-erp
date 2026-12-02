<?php

declare(strict_types=1);

namespace Afree\Base\Events\Inbox;

use Afree\Base\Contracts\Events\Idempotency;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * Records processed messages in base_inbox. The primary key
 * (consumer, message_id) makes a concurrent duplicate wait for the first
 * transaction: if it commits, the duplicate inserts nothing and is skipped;
 * if it rolls back, the duplicate proceeds.
 */
final class DatabaseIdempotency implements Idempotency
{
    public function __construct(
        private readonly ConnectionInterface $database,
    ) {}

    public function once(string $consumer, string $messageId, callable $callback): bool
    {
        if (preg_match(self::CONSUMER_PATTERN, $consumer) !== 1) {
            throw new InvalidArgumentException("Invalid consumer name [{$consumer}].");
        }

        if ($messageId === '' || strlen($messageId) > 64) {
            throw new InvalidArgumentException('Message ids must contain 1 to 64 characters.');
        }

        return $this->database->transaction(function () use ($consumer, $messageId, $callback): bool {
            $inserted = $this->database->table('base_inbox')->insertOrIgnore([
                'consumer' => $consumer,
                'message_id' => $messageId,
                'processed_at' => Carbon::now(),
            ]);

            if ($inserted === 0) {
                return false;
            }

            $callback();

            return true;
        });
    }
}
