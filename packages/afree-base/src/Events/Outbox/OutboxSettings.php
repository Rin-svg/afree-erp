<?php

declare(strict_types=1);

namespace Afree\Base\Events\Outbox;

use InvalidArgumentException;

final readonly class OutboxSettings
{
    public function __construct(
        public int $batchSize = 100,
        public int $maxAttempts = 10,
        public int $leaseSeconds = 300,
        public int $backoffSeconds = 30,
        public int $maxBackoffSeconds = 3600,
    ) {
        if ($batchSize < 1 || $maxAttempts < 1 || $leaseSeconds < 1 || $backoffSeconds < 1 || $maxBackoffSeconds < $backoffSeconds) {
            throw new InvalidArgumentException('Invalid outbox settings.');
        }
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function fromConfig(array $config): self
    {
        return new self(
            batchSize: (int) ($config['batch_size'] ?? 100),
            maxAttempts: (int) ($config['max_attempts'] ?? 10),
            leaseSeconds: (int) ($config['lease_seconds'] ?? 300),
            backoffSeconds: (int) ($config['backoff_seconds'] ?? 30),
            maxBackoffSeconds: (int) ($config['max_backoff_seconds'] ?? 3600),
        );
    }

    /**
     * Delay before the next attempt: backoff * 2^(attempt - 1), capped.
     */
    public function backoffFor(int $attempt): int
    {
        $exponent = min(max($attempt - 1, 0), 20);

        return min($this->backoffSeconds * (2 ** $exponent), $this->maxBackoffSeconds);
    }
}
