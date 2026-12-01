<?php

declare(strict_types=1);

namespace Afree\Base\Http\Middleware;

use Afree\Base\Modules\ModuleRegistry;
use Afree\Base\Modules\ModuleState;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureModuleIsActive
{
    public function __construct(
        private readonly ModuleRegistry $registry,
    ) {}

    public function handle(Request $request, Closure $next, string $moduleId): Response
    {
        abort_unless($this->registry->state($moduleId) === ModuleState::Active, 404);

        return $next($request);
    }
}
