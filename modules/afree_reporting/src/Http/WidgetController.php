<?php

declare(strict_types=1);

namespace Afree\Reporting\Http;

use Afree\Reporting\Application\Dashboards\AddWidget;
use Afree\Reporting\Application\Dashboards\RemoveWidget;
use Afree\Reporting\Application\Dashboards\UpdateWidget;
use Afree\Reporting\Application\Dashboards\WidgetReference;
use Afree\Reporting\Domain\WidgetType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class WidgetController
{
    public function store(string $dashboard, Request $request, AddWidget $addWidget, WidgetReference $references): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'type' => ['required', 'string', Rule::in(WidgetType::values())],
            'reference' => ['required', 'string', 'max:64'],
            'title' => ['sometimes', 'nullable', 'string', 'max:120'],
            'position' => ['sometimes', 'integer', 'min:0', 'max:999'],
            'width' => ['sometimes', 'integer', 'min:1', 'max:4'],
        ]);

        if (! $references->exists(WidgetType::from($input['type']), $input['reference'])) {
            throw ValidationException::withMessages(['reference' => "Aucun indicateur ou rapport [{$input['reference']}]."]);
        }

        return new JsonResponse(['data' => $addWidget($dashboard, $input)->toApiArray()], 201);
    }

    public function update(string $dashboard, string $widget, Request $request, UpdateWidget $updateWidget): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'title' => ['sometimes', 'nullable', 'string', 'max:120'],
            'position' => ['sometimes', 'integer', 'min:0', 'max:999'],
            'width' => ['sometimes', 'integer', 'min:1', 'max:4'],
        ]);

        return new JsonResponse(['data' => $updateWidget($dashboard, $widget, $input)->toApiArray()]);
    }

    public function destroy(string $dashboard, string $widget, RemoveWidget $removeWidget): JsonResponse
    {
        $removeWidget($dashboard, $widget);

        return new JsonResponse(null, 204);
    }
}
