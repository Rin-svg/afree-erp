<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\References;

use Afree\Catalog\Infrastructure\TaxRate;
use Afree\Catalog\Infrastructure\Unit;
use Illuminate\Database\ConnectionInterface;

/**
 * Installs the usual units and the Cameroonian VAT rates for a new
 * organization. Running it again only adds what is missing.
 */
final class InstallDefaultReferences
{
    public const array DEFAULT_UNITS = [
        ['code' => 'PCE', 'name' => 'Pièce', 'symbol' => 'pce', 'decimals' => 0],
        ['code' => 'SAC', 'name' => 'Sac', 'symbol' => 'sac', 'decimals' => 0],
        ['code' => 'KG', 'name' => 'Kilogramme', 'symbol' => 'kg', 'decimals' => 3],
        ['code' => 'L', 'name' => 'Litre', 'symbol' => 'l', 'decimals' => 3],
        ['code' => 'H', 'name' => 'Heure', 'symbol' => 'h', 'decimals' => 2],
    ];

    public const array DEFAULT_TAX_RATES = [
        ['code' => 'TVA1925', 'name' => 'TVA 19,25 %', 'rate' => '19.2500', 'is_default' => true],
        ['code' => 'TVA0', 'name' => 'Exonéré de TVA', 'rate' => '0.0000', 'is_default' => false],
    ];

    public function __construct(private readonly ConnectionInterface $database) {}

    /** @return array{units: int, tax_rates: int} number of rows added */
    public function __invoke(): array
    {
        return $this->database->transaction(function (): array {
            $addedUnits = 0;
            foreach (self::DEFAULT_UNITS as $defaultUnit) {
                if (! Unit::query()->where('code', $defaultUnit['code'])->exists()) {
                    Unit::query()->create($defaultUnit);
                    $addedUnits++;
                }
            }

            $hasDefaultTaxRate = TaxRate::query()->where('is_default', true)->exists();
            $addedTaxRates = 0;
            foreach (self::DEFAULT_TAX_RATES as $defaultTaxRate) {
                if (! TaxRate::query()->where('code', $defaultTaxRate['code'])->exists()) {
                    $defaultTaxRate['is_default'] = $defaultTaxRate['is_default'] && ! $hasDefaultTaxRate;
                    TaxRate::query()->create($defaultTaxRate);
                    $addedTaxRates++;
                }
            }

            return ['units' => $addedUnits, 'tax_rates' => $addedTaxRates];
        });
    }
}
