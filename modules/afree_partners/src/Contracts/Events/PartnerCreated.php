<?php

declare(strict_types=1);

namespace Afree\Partners\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: a partner was created.
 * Other modules subscribe to "partners.partner_created.v1".
 */
final readonly class PartnerCreated implements IntegrationEvent
{
    public function __construct(
        public string $partnerId,
        public string $name,
        public bool $isCustomer,
        public bool $isSupplier,
    ) {}

    public static function eventName(): string
    {
        return 'partners.partner_created';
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
            'is_customer' => $this->isCustomer,
            'is_supplier' => $this->isSupplier,
        ];
    }
}
