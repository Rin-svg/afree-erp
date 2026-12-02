<?php

declare(strict_types=1);

namespace Afree\Demo\Http;

use Afree\Demo\Application\RecordProbe;
use Afree\Demo\Infrastructure\Probe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Thin controller: validation and HTTP mapping only, the rules live in the
 * use case.
 */
final class ProbeController
{
    public function index(): JsonResponse
    {
        $probes = Probe::query()->orderBy('number')->limit(100)->get();

        return new JsonResponse([
            'data' => $probes->map(static fn (Probe $probe): array => $probe->toApiArray())->all(),
        ]);
    }

    public function store(Request $request, RecordProbe $recordProbe): JsonResponse
    {
        /** @var array{status: string} $input */
        $input = $request->validate([
            'status' => ['required', 'string', 'in:ready,archived'],
        ]);

        return new JsonResponse(['data' => $recordProbe($input['status'])->toApiArray()], 201);
    }
}
