<?php

declare(strict_types=1);

namespace Afree\Partners\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: a partner was modified.
 * Other modules subscribe to "partners.partner_updated.v1".
 */
final readonly class PartnerUpdated implements IntegrationEvent
{
    public function __construct(
        public string $partnerId,
        public string $name,
        public string $status,
    ) {}

    public static function eventName(): string
    {
        return 'partners.partner_updated';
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
            'status' => $this->status,
        ];
    }
}
