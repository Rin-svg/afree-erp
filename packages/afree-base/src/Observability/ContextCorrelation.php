<?php

declare(strict_types=1);

namespace Afree\Base\Observability;

use Afree\Base\Contracts\Observability\CorrelationContext;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;

/**
 * Stores the correlation id in Laravel's Context repository so it is added to
 * every log entry and automatically propagated to queued jobs.
 */
final class ContextCorrelation implements CorrelationContext
{
    public const string CONTEXT_KEY = 'correlation_id';

    private const string PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._:-]{7,127}$/';

    public function current(): string
    {
        $current = Context::get(self::CONTEXT_KEY);

        if (is_string($current) && self::isValid($current)) {
            return $current;
        }

        return $this->use((string) Str::uuid7());
    }

    public function use(string $correlationId): string
    {
        $value = self::isValid($correlationId) ? $correlationId : (string) Str::uuid7();
        Context::add(self::CONTEXT_KEY, $value);

        return $value;
    }

    public static function isValid(string $correlationId): bool
    {
        return preg_match(self::PATTERN, $correlationId) === 1;
    }
}
