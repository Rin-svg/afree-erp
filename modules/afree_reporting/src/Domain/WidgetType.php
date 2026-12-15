<?php

declare(strict_types=1);

namespace Afree\Reporting\Domain;

enum WidgetType: string
{
    /** Affiche un indicateur (référence = code de l'indicateur, ex. revenue). */
    case Kpi = 'kpi';

    /** Renvoie vers un rapport prédéfini (référence = code du rapport). */
    case Report = 'report';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }
}
