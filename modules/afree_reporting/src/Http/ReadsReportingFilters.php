<?php

declare(strict_types=1);

namespace Afree\Reporting\Http;

use Afree\Reporting\Application\Kpi\Period;
use Afree\Reporting\Domain\ReportNotFound;
use Afree\Reporting\Domain\UnsupportedExportFormat;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Filtres communs (période, devise) et traduction des erreurs du module
 * en réponses HTTP (404, 422), rendues en application/problem+json par le socle.
 */
trait ReadsReportingFilters
{
    public const string DEFAULT_CURRENCY = 'XAF';

    /** @return array{0: Period, 1: string} */
    private function filters(Request $request): array
    {
        /** @var array{from?: string, to?: string, currency?: string} $input */
        $input = $request->validate([
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d'],
            'currency' => ['sometimes', 'string', 'size:3', 'alpha'],
        ]);

        try {
            $period = Period::between($input['from'] ?? null, $input['to'] ?? null);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['from' => $e->getMessage()]);
        }

        return [$period, strtoupper($input['currency'] ?? self::DEFAULT_CURRENCY)];
    }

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
        } catch (ReportNotFound $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        } catch (UnsupportedExportFormat $e) {
            throw ValidationException::withMessages(['format' => $e->getMessage()]);
        }
    }

    private function userId(Request $request): ?string
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id === null ? null : (string) $id;
    }
}
