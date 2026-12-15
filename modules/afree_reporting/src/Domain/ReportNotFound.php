<?php

declare(strict_types=1);

namespace Afree\Reporting\Domain;

final class ReportNotFound extends \DomainException
{
    public static function withCode(string $code): self
    {
        return new self("Rapport [{$code}] introuvable.");
    }
}
