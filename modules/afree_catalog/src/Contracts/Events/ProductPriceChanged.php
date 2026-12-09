<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Le prix de vente standard d'un produit a changé. Clé d'abonnement : "catalog.product_price_changed.v1".
 *
 * @since 0.1
 */
final readonly class ProductPriceChanged implements IntegrationEvent
{
    public function __construct(
        public string $productId,
        public string $sku,
        public string $oldSalePrice,
        public string $newSalePrice,
        public string $currency,
        public ?string $actorId,
    ) {}

    public static function eventName(): string
    {
        return 'catalog.product_price_changed';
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
            'old_sale_price' => $this->oldSalePrice,
            'new_sale_price' => $this->newSalePrice,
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
            oldSalePrice: (string) $payload['old_sale_price'],
            newSalePrice: (string) $payload['new_sale_price'],
            currency: (string) $payload['currency'],
            actorId: isset($payload['actor_id']) ? (string) $payload['actor_id'] : null,
        );
    }
}
