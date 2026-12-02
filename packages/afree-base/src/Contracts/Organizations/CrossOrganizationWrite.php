<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Organizations;

use Afree\Base\Contracts\Http\ProvidesProblemDetails;
use LogicException;

/**
 * Raised when code tries to write a record for an organization other than
 * the current one, or to move an existing record to another organization.
 */
final class CrossOrganizationWrite extends LogicException implements ProvidesProblemDetails
{
    public static function forModel(string $model): self
    {
        return new self("A [{$model}] record cannot be written for another organization.");
    }

    public static function reassignment(string $model): self
    {
        return new self("The organization of an existing [{$model}] record cannot be changed.");
    }

    public function problemStatus(): int
    {
        return 403;
    }

    public function problemType(): string
    {
        return 'cross-organization-write';
    }

    public function problemTitle(): string
    {
        return 'Writing data of another organization is not allowed.';
    }

    public function problemExtensions(): array
    {
        return [];
    }
}
