<?php

declare(strict_types=1);

namespace Afree\Base\Organizations;

use Afree\Base\Contracts\Organizations\MissingOrganizationContext;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Keeps the current organization in Laravel's Context repository: it is
 * added to log entries and travels with queued jobs, so a job processes data
 * for the organization that dispatched it.
 */
final class ContextOrganization implements OrganizationContext
{
    public const string CONTEXT_KEY = 'organization_id';

    public function id(): ?string
    {
        $id = Context::get(self::CONTEXT_KEY);

        return is_string($id) ? $id : null;
    }

    public function require(): string
    {
        return $this->id() ?? throw MissingOrganizationContext::create();
    }

    public function set(?string $organizationId): void
    {
        if ($organizationId === null) {
            Context::forget(self::CONTEXT_KEY);

            return;
        }

        if (! Str::isUuid($organizationId)) {
            throw new InvalidArgumentException("Organization id [{$organizationId}] is not a UUID.");
        }

        Context::add(self::CONTEXT_KEY, strtolower($organizationId));
    }

    public function runAs(string $organizationId, callable $callback): mixed
    {
        $previous = $this->id();
        $this->set($organizationId);

        try {
            return $callback();
        } finally {
            $this->set($previous);
        }
    }
}
