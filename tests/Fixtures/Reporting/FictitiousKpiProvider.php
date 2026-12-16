<?php

declare(strict_types=1);

namespace Tests\Fixtures\Reporting;

use Afree\Base\Contracts\Reporting\KpiProvider;
use Afree\Base\Contracts\Reporting\KpiValue;
use DateTimeImmutable;

/** DONNÉES FICTIVES : un module imaginaire qui fournit son propre indicateur. */
final class FictitiousKpiProvider implements KpiProvider
{
    public function moduleId(): string
    {
        return 'afree_fictif';
    }

    /** @return list<KpiValue> */
    public function kpis(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        return [new KpiValue('fictitious_tickets', 'Tickets fictifs', '7', null)];
    }
}
