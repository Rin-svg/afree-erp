<?php

declare(strict_types=1);

namespace Afree\Inventory\Http;

use Afree\Inventory\Domain\AdjustmentClosed;
use Afree\Inventory\Domain\WarehouseCodeTaken;
use Illuminate\Database\UniqueConstraintViolationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Turns the module's business exceptions into HTTP errors; the core renders
 * them as application/problem+json.
 */
trait MapsInventoryErrors
{
    /**
     * @template T
     *
     * @param  callable(): T  $action
     * @return T
     */
    private function mapErrors(callable $action): mixed
    {
        try {
            return $action();
        } catch (WarehouseCodeTaken|AdjustmentClosed $e) {
            throw new ConflictHttpException($e->getMessage(), $e);
        } catch (UniqueConstraintViolationException $e) {
            // Two requests created the same code at the same time: the unique index refused the second one.
            throw new ConflictHttpException("Ce code d'entrepôt est déjà utilisé.", $e);
        }
    }
}
