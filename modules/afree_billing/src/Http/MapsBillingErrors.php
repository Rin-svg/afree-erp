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

trait MapsBillingErrors
{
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
