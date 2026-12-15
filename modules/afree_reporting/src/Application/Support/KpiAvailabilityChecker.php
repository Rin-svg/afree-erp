<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Support;

final class KpiAvailabilityChecker
{
public const UNAVAILABLE_LABEL = 'Données indisponibles';

/**
* @param list<string> $activeModules
* @return array{available: bool, status_label: ?string}
*/
public function evaluate(string $sourceModule, array $activeModules): array
{
$normalizedSource = strtolower(trim($sourceModule));
$normalizedActive = array_map(
static fn (string $module): string => strtolower(trim($module)),
$activeModules
);

if ($normalizedSource === '' || !in_array($normalizedSource, $normalizedActive, true)) {
return [
'available' => false,
'status_label' => self::UNAVAILABLE_LABEL,
];
}

return [
'available' => true,
'status_label' => null,
];
}
}
