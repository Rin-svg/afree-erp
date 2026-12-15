<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Support;

use InvalidArgumentException;

final class CurrencyFilterPolicy
{
public const DEFAULT_CURRENCY = 'XAF';

public function normalizeCurrency(?string $currency): string
{
$value = strtoupper(trim((string) $currency));

return $value === '' ? self::DEFAULT_CURRENCY : $value;
}

public function assertSameCurrency(string $leftCurrency, string $rightCurrency): void
{
$left = $this->normalizeCurrency($leftCurrency);
$right = $this->normalizeCurrency($rightCurrency);

if ($left !== $right) {
throw new InvalidArgumentException(
sprintf('Cannot aggregate different currencies: %s vs %s', $left, $right)
);
}
}

/**
* @return array{from: string, to: string}
*/
public function normalizePeriod(?string $from, ?string $to): array
{
$normalizedFrom = ($from === null || trim($from) === '')
? date('Y-m-01')
: trim($from);

$normalizedTo = ($to === null || trim($to) === '')
? date('Y-m-t')
: trim($to);

if ($normalizedFrom > $normalizedTo) {
throw new InvalidArgumentException('Filter "from" date cannot be after "to" date.');
}

return [
'from' => $normalizedFrom,
'to' => $normalizedTo,
];
}
}
