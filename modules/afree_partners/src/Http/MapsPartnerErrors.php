<?php

declare(strict_types=1);

namespace Afree\Partners\Http;

use Afree\Partners\Domain\PartnerArchived;
use Afree\Partners\Domain\PartnerInvalid;
use Afree\Partners\Domain\PartnerNotFound;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Turns the module's business exceptions into HTTP errors (404, 409, 422); the
 * core renders them as application/problem+json.
 */
trait MapsPartnerErrors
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
        } catch (PartnerNotFound $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        } catch (PartnerArchived $e) {
            throw new ConflictHttpException($e->getMessage(), $e);
        } catch (PartnerInvalid $e) {
            throw ValidationException::withMessages(['partner' => $e->getMessage()]);
        }
    }
}
