<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Reporting;

use DateTimeImmutable;

/**
 * Point d'extension des tableaux de bord : un module calcule ses propres
 * indicateurs sans dépendre du module de reporting.
 *
 * Le module l'enregistre dans son ServiceProvider avec
 * $this->app->tag([MonFournisseur::class], KpiProvider::TAG);
 * afree_reporting lit ensuite tous les services marqués de ce tag.
 */
interface KpiProvider
{
    public const string TAG = 'afree.kpi_providers';

    /** Identifiant du module qui calcule ces indicateurs, par exemple "afree_sales". */
    public function moduleId(): string;

    /**
     * Indicateurs de l'organisation courante sur la période [$from, $to].
     *
     * @return list<KpiValue>
     */
    public function kpis(DateTimeImmutable $from, DateTimeImmutable $to): array;
}
