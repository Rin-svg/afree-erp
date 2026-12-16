<?php

declare(strict_types=1);

namespace Tests\Unit\Reporting;

use Afree\Reporting\Application\Kpi\Period;
use Afree\Reporting\Application\Reports\CsvExporter;
use Afree\Reporting\Application\Reports\ReportResult;
use Afree\Reporting\Domain\UnsupportedExportFormat;
use PHPUnit\Framework\TestCase;

/** Export CSV (lignes fictives). */
final class CsvExporterTest extends TestCase
{
    public function test_rows_are_written_with_a_bom_and_semicolons(): void
    {
        $result = new ReportResult(
            'factures_impayees',
            'Factures impayées',
            Period::between('2026-11-01', '2026-11-30'),
            [['key' => 'invoice_number', 'label' => 'Facture'], ['key' => 'remaining', 'label' => 'Reste'], ['key' => 'is_overdue', 'label' => 'Retard']],
            [['invoice_number' => 'FAC-0001', 'remaining' => '56000.00', 'is_overdue' => true]],
            available: true,
        );
        $exporter = new CsvExporter;

        $csv = $exporter->toCsv($result);

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertSame("Facture;Reste;Retard\nFAC-0001;56000.00;oui\n", substr($csv, 3));
        $this->assertSame('factures_impayees_2026-11-01_2026-11-30.csv', $exporter->fileName($result));
    }

    public function test_an_unavailable_report_says_so_in_the_file(): void
    {
        $result = new ReportResult('effectifs_par_departement', 'Effectifs', Period::between('2026-11-01', '2026-11-30'), [['key' => 'department', 'label' => 'Département']], [], available: false);

        $this->assertStringContainsString('"Données indisponibles"', (new CsvExporter)->toCsv($result));
    }

    public function test_only_csv_is_supported(): void
    {
        CsvExporter::assertSupported('csv');

        $this->expectException(UnsupportedExportFormat::class);
        CsvExporter::assertSupported('pdf');
    }
}
