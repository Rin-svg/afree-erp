<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Un produit vient d'être créé. Clé d'abonnement : "catalog.product_created.v1".
 * L'enveloppe du socle ajoute messageId, organizationId, correlationId et occurredAt.
 *
 * @since 0.1
 */
final readonly class ProductCreated implements IntegrationEvent
{
    public function __construct(
        public string $productId,
        public string $sku,
        public string $name,
        public string $type,
        public string $unitId,
        public string $taxRateId,
        public string $salePrice,
        public string $currency,
        public ?string $actorId,
    ) {}

    public static function eventName(): string
    {
        return 'catalog.product_created';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'product_id' => $this->productId,
            'sku' => $this->sku,
            'name' => $this->name,
            'type' => $this->type,
            'unit_id' => $this->unitId,
            'tax_rate_id' => $this->taxRateId,
            'sale_price' => $this->salePrice,
            'currency' => $this->currency,
            'actor_id' => $this->actorId,
        ];
    }

    /** @param array<string, mixed> $payload */
    public static function fromPayload(array $payload): self
    {
        return new self(
            productId: (string) $payload['product_id'],
            sku: (string) $payload['sku'],
            name: (string) $payload['name'],
            type: (string) $payload['type'],
            unitId: (string) $payload['unit_id'],
            taxRateId: (string) $payload['tax_rate_id'],
            salePrice: (string) $payload['sale_price'],
            currency: (string) $payload['currency'],
            actorId: isset($payload['actor_id']) ? (string) $payload['actor_id'] : null,
        );
    }
}
