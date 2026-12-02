<?php

declare(strict_types=1);

namespace Afree\Base\Http\Middleware;

use Afree\Base\Contracts\Observability\CorrelationContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accepts a well-formed incoming correlation id (so a caller can follow its
 * request through our logs) or generates one, then echoes it in the response.
 */
final class AssignCorrelationId
{
    public function __construct(
        private readonly CorrelationContext $correlation,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $incoming = $request->headers->get(CorrelationContext::HEADER);
        $correlationId = $this->correlation->use(is_string($incoming) ? $incoming : '');

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set(CorrelationContext::HEADER, $correlationId);

        return $response;
    }
}
