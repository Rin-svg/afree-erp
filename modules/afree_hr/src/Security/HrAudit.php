<?php

declare(strict_types=1);

namespace Afree\Hr\Security;

use Afree\Base\Audit\AuditLogger;
use Illuminate\Support\Facades\Log;

/** Journal d'audit RH (accès et changements sensibles) via AuditLogger du socle. */
final class HrAudit
{
    /** @param array<string, mixed> $context */
    public function record(string $action, array $context = []): void
    {
        if (class_exists(AuditLogger::class)) {
            app(AuditLogger::class)->record($action, $context);

            return;
        }

        Log::info($action, $context);
    }
}
