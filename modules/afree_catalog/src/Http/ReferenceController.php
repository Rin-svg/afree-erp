<?php

declare(strict_types=1);

namespace Afree\Catalog\Http;

use Afree\Catalog\Application\References\CreateTaxRate;
use Afree\Catalog\Application\References\CreateUnit;
use Afree\Catalog\Application\References\InstallDefaultReferences;
use Afree\Catalog\Infrastructure\TaxRate;
use Afree\Catalog\Infrastructure\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Units of measure and VAT rates. */
final class ReferenceController
{
    use MapsCatalogErrors;

    public function units(): JsonResponse
    {
        return new JsonResponse(['data' => Unit::query()->orderBy('code')->get()->map(static fn (Unit $unit): array => $unit->toApiArray())->values()->all()]);
    }

    public function storeUnit(Request $request, CreateUnit $createUnit): JsonResponse
    {
        /** @var array{code: string, name: string, symbol?: string|null, decimals?: int|string} $unitData */
        $unitData = $request->validate([
            'code' => ['required', 'string', 'max:16', 'alpha_dash'],
            'name' => ['required', 'string', 'max:64'],
            'symbol' => ['sometimes', 'nullable', 'string', 'max:16'],
            'decimals' => ['sometimes', 'integer', 'min:0', 'max:3'],
        ]);

        $unit = $this->mapCatalogErrors(static fn (): Unit => $createUnit($unitData['code'], $unitData['name'], $unitData['symbol'] ?? null, (int) ($unitData['decimals'] ?? 0)));

        return new JsonResponse(['data' => $unit->toApiArray()], 201);
    }

    public function taxRates(): JsonResponse
    {
        return new JsonResponse(['data' => TaxRate::query()->orderBy('code')->get()->map(static fn (TaxRate $taxRate): array => $taxRate->toApiArray())->values()->all()]);
    }

    public function storeTaxRate(Request $request, CreateTaxRate $createTaxRate): JsonResponse
    {
        /** @var array{code: string, name: string, rate: string, is_default?: bool} $taxRateData */
        $taxRateData = $request->validate([
            'code' => ['required', 'string', 'max:16', 'alpha_dash'],
            'name' => ['required', 'string', 'max:64'],
            'rate' => ['required', 'string', 'regex:/^(?:100(?:\.0{1,4})?|[0-9]{1,2}(?:\.[0-9]{1,4})?)$/'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $taxRate = $this->mapCatalogErrors(static fn (): TaxRate => $createTaxRate($taxRateData['code'], $taxRateData['name'], $taxRateData['rate'], (bool) ($taxRateData['is_default'] ?? false)));

        return new JsonResponse(['data' => $taxRate->toApiArray()], 201);
    }

    public function installDefaults(InstallDefaultReferences $installDefaultReferences): JsonResponse
    {
        return new JsonResponse(['data' => $installDefaultReferences()]);
    }
}
