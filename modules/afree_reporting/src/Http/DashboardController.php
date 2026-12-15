<?php

declare(strict_types=1);

namespace Afree\Reporting\Http;

use Afree\Reporting\Application\Dashboards\CreateDashboard;
use Afree\Reporting\Application\Dashboards\DashboardView;
use Afree\Reporting\Application\Dashboards\DeleteDashboard;
use Afree\Reporting\Application\Dashboards\UpdateDashboard;
use Afree\Reporting\Infrastructure\Dashboard;
use Afree\Reporting\Infrastructure\UserRoleCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Contrôleur mince : validation et réponses HTTP, les règles sont dans Application/Dashboards. */
final class DashboardController
{
    use ReadsReportingFilters;

    private const string ROLE_CODE = 'regex:/^[a-z][a-z0-9_]{1,63}$/';

    /** ?mine=1 : seulement les tableaux pour tous et ceux des rôles de l'utilisateur. */
    public function index(Request $request, UserRoleCodes $roles): JsonResponse
    {
        $query = Dashboard::query()->orderByDesc('is_default')->orderBy('name');

        if ($request->boolean('mine')) {
            $userId = $this->userId($request);
            $codes = $userId === null ? [] : $roles->of($userId);
            $query->where(static fn ($visible) => $visible->whereNull('role_code')->orWhereIn('role_code', $codes));
        }

        return new JsonResponse([
            'data' => $query->get()->map(static fn (Dashboard $dashboard): array => $dashboard->toApiArray())->all(),
        ]);
    }

    public function store(Request $request, CreateDashboard $createDashboard): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(required: true));
        $dashboard = $createDashboard($input, $this->userId($request));

        return new JsonResponse(['data' => $dashboard->toApiArray()], 201);
    }

    public function show(string $dashboard, Request $request, DashboardView $view): JsonResponse
    {
        [$period, $currency] = $this->filters($request);
        /** @var Dashboard $found */
        $found = Dashboard::query()->with('widgets')->findOrFail($dashboard);

        return new JsonResponse(['data' => $view->toArray($found, $period, $currency)]);
    }

    public function update(string $dashboard, Request $request, UpdateDashboard $updateDashboard): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(required: false));

        return new JsonResponse(['data' => $updateDashboard($dashboard, $input)->toApiArray()]);
    }

    public function destroy(string $dashboard, DeleteDashboard $deleteDashboard): JsonResponse
    {
        $deleteDashboard($dashboard);

        return new JsonResponse(null, 204);
    }

    /** @return array<string, list<string>> */
    private function rules(bool $required): array
    {
        return [
            'name' => [$required ? 'required' : 'sometimes', 'string', 'max:120'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'role_code' => ['sometimes', 'nullable', 'string', self::ROLE_CODE],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }
}
