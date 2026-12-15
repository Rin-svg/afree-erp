<?php

declare(strict_types=1);

namespace Afree\Inventory\Contracts\Dto;

/**
 * Une ligne de stock demandée par un autre module : un produit, un entrepôt, une quantité.
 *
 * La quantité est toujours positive et écrite en chaîne décimale à trois décimales
 * ("2.000"). Le sens (entrée ou sortie) vient de l'appel, jamais du signe.
 *
 * @since 0.1
 */
final readonly class StockLine
{
    public function __construct(
        public string $productId,
        public string $warehouseId,
        public string $quantity,
    ) {}

    public function isValid(): bool
    {
        return preg_match('/^\d+(\.\d{1,3})?$/', $this->quantity) === 1
            && (float) $this->quantity > 0.0;
    }
}
