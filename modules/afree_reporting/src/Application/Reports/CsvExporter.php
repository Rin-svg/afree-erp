<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Reports;

use Afree\Reporting\Application\Kpi\KpiResult;
use Afree\Reporting\Domain\UnsupportedExportFormat;

/**
 * Transforme un résultat de rapport en fichier CSV (séparateur « ; » pour Excel en français).
 */
final class CsvExporter
{
    public const array FORMATS = ['csv'];

    public static function assertSupported(string $format): void
    {
        if (! in_array($format, self::FORMATS, true)) {
            throw UnsupportedExportFormat::of($format);
        }
    }

    public function toCsv(ReportResult $result): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw new \RuntimeException('Impossible de créer le fichier CSV.');
        }

        // BOM UTF-8 pour que les accents s'affichent bien dans Excel.
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, array_map(static fn (array $column): string => $column['label'], $result->columns), ';', '"', '\\');

        if (! $result->available) {
            fputcsv($handle, [KpiResult::UNAVAILABLE_MESSAGE], ';', '"', '\\');
        }

        foreach ($result->rows as $row) {
            $line = [];
            foreach ($result->columns as $column) {
                $value = $row[$column['key']] ?? '';
                $line[] = is_bool($value) ? ($value ? 'oui' : 'non') : (string) $value;
            }
            fputcsv($handle, $line, ';', '"', '\\');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    public function fileName(ReportResult $result): string
    {
        return sprintf('%s_%s_%s.csv', $result->code, $result->period->fromDate(), $result->period->toDate());
    }
}
