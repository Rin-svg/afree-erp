<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Testing;

use Afree\Base\Contracts\Events\Idempotency;
use PHPUnit\Framework\Assert;

final class IdempotencyFake implements Idempotency
{
    /** @var array<string, true> */
    private array $processed = [];

    public function once(string $consumer, string $messageId, callable $callback): bool
    {
        $key = $consumer."\0".$messageId;

        if (isset($this->processed[$key])) {
            return false;
        }

        $callback();
        $this->processed[$key] = true;

        return true;
    }

    public function assertProcessed(string $consumer, string $messageId): void
    {
        Assert::assertArrayHasKey(
            $consumer."\0".$messageId,
            $this->processed,
            "Message [{$messageId}] was not processed by [{$consumer}].",
        );
    }

    public function assertNotProcessed(string $consumer, string $messageId): void
    {
        Assert::assertArrayNotHasKey(
            $consumer."\0".$messageId,
            $this->processed,
            "Message [{$messageId}] was unexpectedly processed by [{$consumer}].",
        );
    }
}
