<?php

declare(strict_types=1);

namespace Afree\Sales\Http;

use Afree\Sales\Domain\SalesConflict;
use Afree\Sales\Domain\SalesInvalid;
use Afree\Sales\Domain\SalesNotFound;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Turns the module's business exceptions into HTTP errors (404, 409, 422); the
 * core renders them as application/problem+json.
 */
trait MapsSalesErrors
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
        } catch (SalesNotFound $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        } catch (SalesConflict $e) {
            throw new ConflictHttpException($e->getMessage(), $e);
        } catch (SalesInvalid $e) {
            throw ValidationException::withMessages(['sales' => $e->getMessage()]);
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
