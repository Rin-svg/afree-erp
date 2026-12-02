<?php

declare(strict_types=1);

namespace Afree\Base\Http\Problems;

use Afree\Base\Contracts\Http\ProvidesProblemDetails;
use Afree\Base\Contracts\Observability\CorrelationContext;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Renders API errors as RFC 9457 "application/problem+json" documents.
 *
 * Only API requests (paths under /api or clients asking for JSON) are
 * handled; HTML pages keep Laravel's default rendering.
 */
final class ProblemDetailsRenderer
{
    public const string CONTENT_TYPE = 'application/problem+json';

    public const string TYPE_BASE_URI = 'https://afree-erp.dev/problems/';

    public function __construct(
        private readonly CorrelationContext $correlation,
        private readonly bool $debug = false,
    ) {}

    public function render(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            return null;
        }

        [$status, $type, $title, $detail, $extensions, $headers] = $this->describe($exception);

        $problem = [
            'type' => $type === null ? 'about:blank' : self::TYPE_BASE_URI.$type,
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
            'instance' => '/'.ltrim($request->path(), '/'),
            'correlation_id' => $this->correlation->current(),
            ...$extensions,
        ];

        if ($this->debug && $status >= 500) {
            $problem['debug'] = [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile().':'.$exception->getLine(),
            ];
        }

        return new JsonResponse(
            array_filter($problem, static fn (mixed $value): bool => $value !== null),
            $status,
            [...$headers, 'Content-Type' => self::CONTENT_TYPE],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );
    }

    /**
     * @return array{int, ?string, string, ?string, array<string, mixed>, array<string, string>}
     */
    private function describe(Throwable $exception): array
    {
        if ($exception instanceof ProvidesProblemDetails) {
            $status = $exception->problemStatus();

            return [
                $status,
                $exception->problemType(),
                $exception->problemTitle(),
                $exception->getMessage() === '' ? null : $exception->getMessage(),
                $exception->problemExtensions(),
                [],
            ];
        }

        if ($exception instanceof ValidationException) {
            return [
                $exception->status,
                'validation-error',
                'The request contains invalid data.',
                'One or more fields failed validation.',
                ['errors' => $exception->errors()],
                [],
            ];
        }

        if ($exception instanceof AuthenticationException) {
            return [401, 'unauthenticated', 'Authentication is required.', null, [], []];
        }

        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            /** @var array<string, string> $headers */
            $headers = $exception->getHeaders();

            return [
                $status,
                null,
                $this->statusTitle($status),
                $status < 500 && $exception->getMessage() !== '' ? $exception->getMessage() : null,
                [],
                $headers,
            ];
        }

        return [500, null, $this->statusTitle(500), 'An unexpected error occurred.', [], []];
    }

    private function statusTitle(int $status): string
    {
        return Response::$statusTexts[$status] ?? 'Error';
    }
}
