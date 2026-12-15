<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\References;

use Afree\Catalog\Domain\CatalogInvalid;
use Afree\Catalog\Infrastructure\TaxRate;
use Illuminate\Database\ConnectionInterface;

/** Creates a VAT rate; a new default rate replaces the previous default. */
final class CreateTaxRate
{
    public function __construct(private readonly ConnectionInterface $database) {}

    public function __invoke(string $code, string $name, string $rate, bool $isDefault): TaxRate
    {
        return $this->database->transaction(function () use ($code, $name, $rate, $isDefault): TaxRate {
            $code = strtoupper(trim($code));

            if (TaxRate::query()->where('code', $code)->exists()) {
                throw CatalogInvalid::duplicateCode($code);
            }

            if ($isDefault) {
                TaxRate::query()->where('is_default', true)->update(['is_default' => false]);
            }

            return TaxRate::query()->create([
                'code' => $code,
                'name' => trim($name),
                'rate' => $rate,
                'is_default' => $isDefault,
            ]);
        });
    }
}
