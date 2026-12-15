<?php

declare(strict_types=1);

namespace Afree\Inventory\Http;

use Afree\Inventory\Application\ArchiveWarehouse;
use Afree\Inventory\Application\CreateWarehouse;
use Afree\Inventory\Application\UpdateWarehouse;
use Afree\Inventory\Infrastructure\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Thin controller: validation and HTTP mapping only, the rules live in the
 * use cases.
 */
final class WarehouseController
{
    use MapsInventoryErrors;

    public function index(): JsonResponse
    {
        $warehouses = Warehouse::query()->orderByDesc('is_default')->orderBy('code')->get();

        return new JsonResponse([
            'data' => $warehouses->map(static fn (Warehouse $warehouse): array => $warehouse->toApiArray())->all(),
        ]);
    }

    public function show(string $warehouse): JsonResponse
    {
        /** @var Warehouse $found */
        $found = Warehouse::query()->findOrFail($warehouse);

        return new JsonResponse(['data' => $found->toApiArray()]);
    }

    public function store(Request $request, CreateWarehouse $createWarehouse): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(required: true));
        $warehouse = $this->mapErrors(static fn (): Warehouse => $createWarehouse($input));

        return new JsonResponse(['data' => $warehouse->toApiArray()], 201);
    }

    public function update(string $warehouse, Request $request, UpdateWarehouse $updateWarehouse): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(required: false));
        $updated = $this->mapErrors(static fn (): Warehouse => $updateWarehouse($warehouse, $input));

        return new JsonResponse(['data' => $updated->toApiArray()]);
    }

    public function destroy(string $warehouse, ArchiveWarehouse $archiveWarehouse): JsonResponse
    {
        $archiveWarehouse($warehouse);

        return new JsonResponse(null, 204);
    }

    /** @return array<string, list<string>> */
    private function rules(bool $required): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'code' => [$presence, 'string', 'max:32', 'regex:/^[A-Za-z0-9_-]+$/'],
            'name' => [$presence, 'string', 'max:200'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }
}
