<?php

declare(strict_types=1);

namespace Afree\Inventory\Contracts\Exceptions;

use Afree\Base\Contracts\Http\ProvidesProblemDetails;
use Afree\Inventory\Contracts\Dto\StockLine;
use DomainException;

/**
 * Le stock disponible ne couvre pas la quantité demandée.
 * Le code HTTP est 409 : l'appelant peut réessayer après une entrée de stock.
 *
 * @since 0.1
 */
final class InsufficientStock extends DomainException implements ProvidesProblemDetails
{
    public static function forLine(StockLine $line, string $availableQuantity): self
    {
        return new self(
            "Stock insuffisant pour le produit {$line->productId} dans l'entrepôt {$line->warehouseId} : "
            ."demandé {$line->quantity}, disponible {$availableQuantity}.",
        );
    }

    public function problemStatus(): int
    {
        return 409;
    }

    public function problemType(): string
    {
        return 'inventory-insufficient-stock';
    }

    public function problemTitle(): string
    {
        return 'Stock insuffisant.';
    }

    public function problemExtensions(): array
    {
        return [];
    }
}
