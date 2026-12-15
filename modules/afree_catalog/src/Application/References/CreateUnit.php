<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\References;

use Afree\Catalog\Domain\CatalogInvalid;
use Afree\Catalog\Infrastructure\Unit;

final class CreateUnit
{
    public function __invoke(string $code, string $name, ?string $symbol, int $decimals): Unit
    {
        $code = strtoupper(trim($code));

        if (Unit::query()->where('code', $code)->exists()) {
            throw CatalogInvalid::duplicateCode($code);
        }

        return Unit::query()->create([
            'code' => $code,
            'name' => trim($name),
            'symbol' => $symbol,
            'decimals' => $decimals,
        ]);
    }
}
