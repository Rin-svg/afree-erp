<?php

declare(strict_types=1);

namespace Afree\Billing\Http;

use Afree\Billing\Domain\BillingConflict;
use Afree\Billing\Domain\BillingInvalid;
use Afree\Billing\Domain\BillingNotFound;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Turns the module's business exceptions into HTTP errors (404, 409, 422); the
 * core renders them as application/problem+json.
 */
trait MapsBillingErrors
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
        } catch (BillingNotFound $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        } catch (BillingConflict $e) {
            throw new ConflictHttpException($e->getMessage(), $e);
        } catch (BillingInvalid $e) {
            throw ValidationException::withMessages(['billing' => $e->getMessage()]);
        }
    }

    /**
     * @param  LengthAwarePaginator<int, mixed>  $page
     * @return array{current_page: int, per_page: int, total: int, last_page: int}
     */
    private function pageMeta(LengthAwarePaginator $page): array
    {
        return [
            'current_page' => $page->currentPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
            'last_page' => $page->lastPage(),
        ];
    }
}
