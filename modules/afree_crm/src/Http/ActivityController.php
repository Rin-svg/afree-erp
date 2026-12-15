<?php

declare(strict_types=1);

namespace Afree\Crm\Http;

use Afree\Crm\Application\AddActivity;
use Afree\Crm\Application\CompleteActivity;
use Afree\Crm\Application\ListActivities;
use Afree\Crm\Application\RemoveActivity;
use Afree\Crm\Infrastructure\Activity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/**
 * Thin controller: validation and HTTP mapping only, the rules live in the
 * use cases.
 */
final class ActivityController
{
    use MapsCrmErrors;

    public function forLead(string $lead, ListActivities $listActivities): JsonResponse
    {
        return $this->collection($this->mapErrors(static fn (): Collection => $listActivities->forLead($lead)));
    }

    public function forOpportunity(string $opportunity, ListActivities $listActivities): JsonResponse
    {
        return $this->collection($this->mapErrors(static fn (): Collection => $listActivities->forOpportunity($opportunity)));
    }

    public function storeForLead(string $lead, Request $request, AddActivity $addActivity): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(CrmRules::activity());
        $activity = $this->mapErrors(static fn (): Activity => $addActivity($lead, null, $input));

        return new JsonResponse(['data' => $activity->toApiArray()], 201);
    }

    public function storeForOpportunity(string $opportunity, Request $request, AddActivity $addActivity): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(CrmRules::activity());
        $activity = $this->mapErrors(static fn (): Activity => $addActivity(null, $opportunity, $input));

        return new JsonResponse(['data' => $activity->toApiArray()], 201);
    }

    public function complete(string $activity, CompleteActivity $completeActivity): JsonResponse
    {
        $completed = $this->mapErrors(static fn (): Activity => $completeActivity($activity));

        return new JsonResponse(['data' => $completed->toApiArray()]);
    }

    public function destroy(string $activity, RemoveActivity $removeActivity): Response
    {
        $this->mapErrors(static fn () => $removeActivity($activity));

        return new Response(status: 204);
    }

    /** @param Collection<int, Activity> $activities */
    private function collection(Collection $activities): JsonResponse
    {
        return new JsonResponse([
            'data' => $activities->map(static fn (Activity $activity): array => $activity->toApiArray())->values()->all(),
        ]);
    }
}
