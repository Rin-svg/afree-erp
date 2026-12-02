<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Organizations;

use Afree\Base\Contracts\Http\ProvidesProblemDetails;
use LogicException;

/**
 * Raised when organization-scoped data is accessed without an organization.
 * Access fails closed: no organization never means "every organization".
 */
final class MissingOrganizationContext extends LogicException implements ProvidesProblemDetails
{
    public static function create(): self
    {
        return new self('No organization is associated with this request.');
    }

    public function problemStatus(): int
    {
        return 403;
    }

    public function problemType(): string
    {
        return 'organization-required';
    }

    public function problemTitle(): string
    {
        return 'An organization is required.';
    }

    public function problemExtensions(): array
    {
        return [];
    }
}
