<?php

declare(strict_types=1);

namespace Afree\Hr\Http;

use Afree\Hr\Domain\AttendanceInvalid;
use Afree\Hr\Domain\EmployeeChildNotFound;
use Afree\Hr\Domain\EmployeeInvalid;
use Afree\Hr\Domain\EmployeeNotFound;
use Afree\Hr\Domain\EmployeeTerminated;
use Afree\Hr\Domain\LeaveConflict;
use Afree\Hr\Domain\LeaveRequestInvalid;
use Afree\Hr\Domain\LeaveRequestNotFound;
use Afree\Hr\Domain\LeaveTypeInvalid;
use Afree\Hr\Domain\LeaveTypeNotFound;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Traduit les erreurs métier du module en erreurs HTTP (404, 409, 422),
 * rendues en application/problem+json par le socle.
 */
trait MapsHrErrors
{
    /**
     * Quand l'employé ou le type de congé vient du corps de la requête
     * ($fromBody), une référence inconnue est une erreur de saisie (422).
     *
     * @template T
     *
     * @param  callable(): T  $action
     * @return T
     */
    private function mapErrors(callable $action, bool $fromBody = false): mixed
    {
        try {
            return $action();
        } catch (EmployeeNotFound|EmployeeChildNotFound|LeaveTypeNotFound $e) {
            if ($fromBody) {
                throw ValidationException::withMessages(['reference' => $e->getMessage()]);
            }

            throw new NotFoundHttpException($e->getMessage(), $e);
        } catch (LeaveRequestNotFound $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        } catch (EmployeeTerminated|LeaveConflict $e) {
            throw new ConflictHttpException($e->getMessage(), $e);
        } catch (EmployeeInvalid|LeaveTypeInvalid|LeaveRequestInvalid|AttendanceInvalid $e) {
            throw ValidationException::withMessages(['hr' => $e->getMessage()]);
        }
    }

    /**
     * @template TModel of object
     *
     * @param  LengthAwarePaginator<int, TModel>  $page
     * @param  callable(TModel): array<string, mixed>  $toArray
     */
    private function paginated(LengthAwarePaginator $page, callable $toArray): JsonResponse
    {
        return new JsonResponse([
            'data' => array_map($toArray, $page->items()),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ]);
    }

    private function userId(Request $request): ?string
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id === null ? null : (string) $id;
    }
}
