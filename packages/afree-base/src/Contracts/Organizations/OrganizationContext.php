<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Organizations;

/**
 * The organization on whose behalf the current request, job or command runs.
 *
 * Every business table carries organization_id; code must read the current
 * organization from here instead of trusting a value sent by the client.
 */
interface OrganizationContext
{
    /** Current organization id, or null when none has been resolved. */
    public function id(): ?string;

    /**
     * Current organization id.
     *
     * @throws MissingOrganizationContext when no organization is set
     */
    public function require(): string;

    public function set(?string $organizationId): void;

    /**
     * Runs the callback on behalf of another organization and restores the
     * previous one afterwards, even if the callback throws.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult
     */
    public function runAs(string $organizationId, callable $callback): mixed;
}
