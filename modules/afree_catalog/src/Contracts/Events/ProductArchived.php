<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Un produit a été archivé : il ne doit plus être proposé à la vente. Clé d'abonnement : "catalog.product_archived.v1".
 *
 * @since 0.1
 */
final readonly class ProductArchived implements IntegrationEvent
{
    public function __construct(
        public string $productId,
        public string $sku,
        public string $type,
        public ?string $actorId,
    ) {}

    public static function eventName(): string
    {
        return 'catalog.product_archived';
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
            'type' => $this->type,
            'actor_id' => $this->actorId,
        ];
    }

    /** @param array<string, mixed> $payload */
    public static function fromPayload(array $payload): self
    {
        return new self(
            productId: (string) $payload['product_id'],
            sku: (string) $payload['sku'],
            type: (string) $payload['type'],
            actorId: isset($payload['actor_id']) ? (string) $payload['actor_id'] : null,
        );
    }
}
