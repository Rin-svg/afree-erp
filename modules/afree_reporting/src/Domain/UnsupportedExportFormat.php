<?php

declare(strict_types=1);

namespace Afree\Reporting\Domain;

final class UnsupportedExportFormat extends \DomainException
{
    public static function of(string $format): self
    {
        return new self("Le format d'export [{$format}] n'est pas pris en charge. Format disponible : csv.");
    }
}
