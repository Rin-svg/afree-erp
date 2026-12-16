<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\Products;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Catalog\Domain\CatalogInvalid;
use Afree\Catalog\Domain\ProductType;
use Afree\Catalog\Infrastructure\Category;
use Afree\Catalog\Infrastructure\Product;
use Afree\Catalog\Infrastructure\TaxRate;
use Afree\Catalog\Infrastructure\Unit;
use Illuminate\Database\ConnectionInterface;

/**
 * Imports a catalogue from a CSV file (an Excel sheet saved as CSV, comma or
 * semicolon separated). Every line is checked on its own: it is created
 * through CreateProduct, or rejected with its line number and the reason
 * (duplicate SKU in the file or in the catalogue, unknown unit or VAT, bad
 * price...). Unknown categories are created on the fly.
 *
 * Header (any order, case-insensitive): sku, name, type, unit, tax,
 * sale_price, and optionally cost_price, category, barcode, description.
 */
final class ImportProducts
{
    public const int MAXIMUM_ROWS = 1000;

    private const array REQUIRED_COLUMNS = ['sku', 'name', 'type', 'unit', 'tax', 'sale_price'];

    private const string DECIMAL_PATTERN = '/^(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,2})?$/';

    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly CreateProduct $createProduct,
        private readonly AuditTrail $auditTrail,
    ) {}

    public function __invoke(string $csvContent, ?string $actorId = null): ImportReport
    {
        $csvLines = preg_split('/\r\n|\n|\r/', $this->removeByteOrderMark($csvContent)) ?: [];
        $columnPositions = null;
        $separator = ',';
        /** @var list<array{line: int, cells: list<string|null>}> $dataRows */
        $dataRows = [];

        foreach ($csvLines as $lineIndex => $csvLine) {
            if (trim($csvLine) === '') {
                continue;
            }

            if ($columnPositions === null) {
                $separator = substr_count($csvLine, ';') > substr_count($csvLine, ',') ? ';' : ',';
                $columnPositions = $this->readHeader($csvLine, $separator);

                continue;
            }

            /** @var list<string|null> $cells */
            $cells = str_getcsv($csvLine, $separator, escape: '');
            $dataRows[] = ['line' => $lineIndex + 1, 'cells' => $cells];
        }

        if ($columnPositions === null) {
            throw CatalogInvalid::invalidCsvHeader();
        }

        if (count($dataRows) > self::MAXIMUM_ROWS) {
            throw CatalogInvalid::tooManyRows(self::MAXIMUM_ROWS);
        }

        return $this->database->transaction(function () use ($columnPositions, $dataRows, $actorId): ImportReport {
            $unitIdsByCode = $this->idsByLowerCaseKey(Unit::query()->pluck('id', 'code')->all());
            $taxRateIdsByCode = $this->idsByLowerCaseKey(TaxRate::query()->pluck('id', 'code')->all());
            $categoryIdsByName = $this->idsByLowerCaseKey(Category::query()->whereNull('parent_id')->pluck('id', 'name')->all());
            /** @var array<string, true> $knownSkus */
            $knownSkus = array_fill_keys(Product::query()->pluck('sku')->map(static fn (mixed $sku): string => mb_strtolower((string) $sku))->all(), true);

            $importedCount = 0;
            $rejectedCount = 0;
            $errors = [];

            foreach ($dataRows as $dataRow) {
                $cellValue = static function (string $columnName) use ($columnPositions, $dataRow): string {
                    $position = $columnPositions[$columnName] ?? null;

                    return $position === null ? '' : trim((string) ($dataRow['cells'][$position] ?? ''));
                };

                $sku = $cellValue('sku');
                $problems = [];

                if ($sku === '') {
                    $problems[] = 'référence (sku) manquante';
                } elseif (isset($knownSkus[mb_strtolower($sku)])) {
                    $problems[] = "doublon : la référence « {$sku} » existe déjà";
                }

                if ($cellValue('name') === '') {
                    $problems[] = 'nom manquant';
                }

                $type = mb_strtolower($cellValue('type'));
                if (! in_array($type, ProductType::values(), true)) {
                    $problems[] = 'type inconnu (storable, consumable ou service)';
                }

                $unitId = $unitIdsByCode[mb_strtolower($cellValue('unit'))] ?? null;
                if ($unitId === null) {
                    $problems[] = "unité « {$cellValue('unit')} » inconnue";
                }

                $taxRateId = $taxRateIdsByCode[mb_strtolower($cellValue('tax'))] ?? null;
                if ($taxRateId === null) {
                    $problems[] = "TVA « {$cellValue('tax')} » inconnue";
                }

                $salePrice = str_replace(',', '.', $cellValue('sale_price'));
                if (preg_match(self::DECIMAL_PATTERN, $salePrice) !== 1) {
                    $problems[] = 'prix de vente invalide';
                }

                $costPrice = str_replace(',', '.', $cellValue('cost_price'));
                if ($costPrice !== '' && preg_match(self::DECIMAL_PATTERN, $costPrice) !== 1) {
                    $problems[] = 'coût d\'achat invalide';
                }

                if ($problems !== []) {
                    $rejectedCount++;
                    foreach ($problems as $problem) {
                        $errors[] = ['line' => $dataRow['line'], 'message' => $problem];
                    }

                    continue;
                }

                $categoryName = $cellValue('category');
                $categoryId = null;
                if ($categoryName !== '') {
                    $categoryId = $categoryIdsByName[mb_strtolower($categoryName)]
                        ??= Category::query()->create(['name' => $categoryName, 'parent_id' => null])->id;
                }

                ($this->createProduct)([
                    'sku' => $sku,
                    'name' => $cellValue('name'),
                    'type' => $type,
                    'unit_id' => $unitId,
                    'tax_rate_id' => $taxRateId,
                    'sale_price' => $salePrice,
                    'cost_price' => $costPrice === '' ? '0' : $costPrice,
                    'category_id' => $categoryId,
                    'barcode' => $cellValue('barcode') === '' ? null : $cellValue('barcode'),
                    'description' => $cellValue('description') === '' ? null : $cellValue('description'),
                ], $actorId);

                $knownSkus[mb_strtolower($sku)] = true;
                $importedCount++;
            }

            $this->auditTrail->record('catalog.product.imported', null, null, [], [
                'imported' => $importedCount,
                'rejected' => $rejectedCount,
            ]);

            return new ImportReport($importedCount, $rejectedCount, $errors);
        });
    }

    /** @return array<string, int> */
    private function readHeader(string $headerLine, string $separator): array
    {
        $columnPositions = [];
        foreach (str_getcsv($headerLine, $separator, escape: '') as $position => $columnName) {
            $columnPositions[mb_strtolower(trim((string) $columnName))] = $position;
        }

        foreach (self::REQUIRED_COLUMNS as $requiredColumn) {
            if (! array_key_exists($requiredColumn, $columnPositions)) {
                throw CatalogInvalid::invalidCsvHeader();
            }
        }

        return $columnPositions;
    }

    /**
     * @param  array<array-key, mixed>  $idsByKey
     * @return array<string, string>
     */
    private function idsByLowerCaseKey(array $idsByKey): array
    {
        $idsByLowerCaseKey = [];
        foreach ($idsByKey as $key => $id) {
            $idsByLowerCaseKey[mb_strtolower((string) $key)] = (string) $id;
        }

        return $idsByLowerCaseKey;
    }

    private function removeByteOrderMark(string $csvContent): string
    {
        return str_starts_with($csvContent, "\u{FEFF}") ? substr($csvContent, 3) : $csvContent;
    }
}
