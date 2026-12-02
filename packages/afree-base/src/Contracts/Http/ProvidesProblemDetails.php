<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Http;

/**
 * Implemented by domain exceptions that know how to describe themselves as an
 * RFC 9457 problem. The exception message becomes the "detail" member, so it
 * must be safe to show to an API client.
 */
interface ProvidesProblemDetails
{
    /** HTTP status code, for example 409 or 422. */
    public function problemStatus(): int;

    /**
     * Stable kebab-case identifier appended to the problem type base URI,
     * for example "insufficient-stock".
     */
    public function problemType(): string;

    /** Short, human-readable summary that does not vary between occurrences. */
    public function problemTitle(): string;

    /**
     * Additional members merged into the problem document.
     *
     * @return array<string, mixed>
     */
    public function problemExtensions(): array;
}
