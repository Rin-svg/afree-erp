<?php

declare(strict_types=1);

namespace Afree\Catalog\Http;

use Afree\Catalog\Domain\CatalogInvalid;
use Afree\Catalog\Domain\ProductAlreadyArchived;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Turns the catalogue's business exceptions into HTTP errors. ProductNotFound
 * and ProductNotSellable carry their own problem details (404 and 409).
 */
trait MapsCatalogErrors
{
    /**
     * @template T
     *
     * @param  callable(): T  $action
     * @return T
     */
    private function mapCatalogErrors(callable $action): mixed
    {
        try {
            return $action();
        } catch (ProductAlreadyArchived $exception) {
            throw new ConflictHttpException($exception->getMessage(), $exception);
        } catch (CatalogInvalid $exception) {
            throw ValidationException::withMessages([$exception->field => $exception->getMessage()]);
        }
    }
}
