<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Kpi;

use Afree\Base\Contracts\Reporting\KpiProvider;
use Afree\Reporting\Application\SourceAvailability;
use Illuminate\Contracts\Container\Container;

/**
 * Rassemble les indicateurs : ceux calculés par le reporting (BuiltInKpis)
 * et ceux fournis par les autres modules via KpiProvider.
 */
final class KpiService
{
    public function __construct(
        private readonly BuiltInKpis $builtIn,
        private readonly SourceAvailability $sources,
        private readonly Container $container,
    ) {}

    /** @return list<KpiResult> */
    public function all(Period $period, string $currency): array
    {
        $results = [];

        foreach (BuiltInKpis::DEFINITIONS as $code => [$label, $source, $unit]) {
            $unit = $unit === 'currency' ? $currency : $unit;

            $results[] = $this->sources->isAvailable($source)
                ? new KpiResult($code, $label, $source->value, $this->builtIn->compute($code, $period, $currency), $unit)
                : KpiResult::unavailable($code, $label, $source->value, $unit);
        }

        foreach ($this->providers() as $provider) {
            foreach ($provider->kpis($period->from, $period->to) as $kpi) {
                $results[] = new KpiResult($kpi->code, $kpi->label, $provider->moduleId(), $kpi->value, $kpi->unit);
            }
        }

        return $results;
    }

    public function find(string $code, Period $period, string $currency): ?KpiResult
    {
        foreach ($this->all($period, $currency) as $kpi) {
            if ($kpi->code === $code) {
                return $kpi;
            }
        }

        return null;
    }

    /** Codes des indicateurs connus, pour valider les widgets. @return list<string> */
    public function codes(): array
    {
        $codes = array_keys(BuiltInKpis::DEFINITIONS);
        foreach ($this->providers() as $provider) {
            foreach ($provider->kpis(new \DateTimeImmutable('today'), new \DateTimeImmutable('today')) as $kpi) {
                $codes[] = $kpi->code;
            }
        }

        return array_values(array_unique($codes));
    }

    /** @return iterable<KpiProvider> */
    private function providers(): iterable
    {
        foreach ($this->container->tagged(KpiProvider::TAG) as $provider) {
            if ($provider instanceof KpiProvider) {
                yield $provider;
            }
        }
    }
}
