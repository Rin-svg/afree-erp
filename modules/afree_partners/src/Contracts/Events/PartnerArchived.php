<?php

declare(strict_types=1);

namespace Afree\Partners\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: a partner was archived (never deleted).
 * Other modules subscribe to "partners.partner_archived.v1".
 */
final readonly class PartnerArchived implements IntegrationEvent
{
    public function __construct(
        public string $partnerId,
        public string $name,
    ) {}

    public static function eventName(): string
    {
        return 'partners.partner_archived';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'partner_id' => $this->partnerId,
            'name' => $this->name,
        ];
    }
}
