<?php

declare(strict_types=1);

namespace Afree\Purchase\Http;

use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

trait MapsPurchaseErrors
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
        } catch (DomainException $e) {
            throw new ConflictHttpException($e->getMessage(), $e);
        } catch (UniqueConstraintViolationException $e) {
            throw new ConflictHttpException('Cette référence de commande existe déjà.', $e);
        }
    }
}
