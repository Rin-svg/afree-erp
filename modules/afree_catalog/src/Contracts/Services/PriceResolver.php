<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Services;

use Afree\Catalog\Contracts\Dto\PriceResolutionRequest;
use Afree\Catalog\Contracts\Dto\ResolvedPrice;
use Afree\Catalog\Contracts\Exceptions\ProductNotFound;
use Afree\Catalog\Contracts\Exceptions\ProductNotSellable;

/**
 * Donne le prix unitaire HT applicable.
 * Ordre : liste de prix du client > liste générique (palier de quantité le plus haut atteint) > prix standard du produit.
 *
 * @since 0.1
 */
interface PriceResolver
{
    /**
     * @throws ProductNotFound
     * @throws ProductNotSellable
     */
    public function resolve(PriceResolutionRequest $request): ResolvedPrice;
}
