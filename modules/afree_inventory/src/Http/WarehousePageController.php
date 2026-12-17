<?php

declare(strict_types=1);

namespace Afree\Inventory\Http;

use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Inventory\Application\ArchiveWarehouse;
use Afree\Inventory\Application\CreateWarehouse;
use Afree\Inventory\Application\UpdateWarehouse;
use Afree\Inventory\Domain\WarehouseCodeTaken;
use Afree\Inventory\Infrastructure\Models\StockLevel;
use Afree\Inventory\Infrastructure\Warehouse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Écran web des entrepôts : liste, création, modification et archivage.
 * Les règles (code unique, entrepôt par défaut) restent dans les cas d'usage.
 */
final class WarehousePageController
{
    private const string LIST_URL = '/inventory/warehouses';

    public function index(Request $request, Navigation $navigation): View
    {
        $search = $request->string('q')->trim()->toString();
        $showArchived = $request->boolean('archived');

        $query = $showArchived ? Warehouse::onlyTrashed() : Warehouse::query();

        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(static function (Builder $builder) use ($term): void {
                $builder->where('code', 'like', $term)
                    ->orWhere('name', 'like', $term)
                    ->orWhere('address', 'like', $term);
            });
        }

        $warehouses = $query->orderByDesc('is_default')->orderBy('code')->limit(100)->get();

        /** @var array<string, int> $productCounts */
        $productCounts = StockLevel::query()
            ->whereIn('warehouse_id', $warehouses->pluck('id')->all())
            ->where('quantity_on_hand', '>', 0)
            ->selectRaw('warehouse_id, count(*) as products')
            ->groupBy('warehouse_id')
            ->pluck('products', 'warehouse_id')
            ->map(static fn (mixed $count): int => (int) $count)
            ->all();

        return $this->page('afree_inventory::warehouses.index', $request, $navigation, [
            'warehouses' => $warehouses,
            'productCounts' => $productCounts,
            'search' => $search,
            'showArchived' => $showArchived,
            'counts' => [
                'active' => Warehouse::query()->count(),
                'archived' => Warehouse::onlyTrashed()->count(),
            ],
        ]);
    }

    public function create(Request $request, Navigation $navigation): View
    {
        return $this->page('afree_inventory::warehouses.form', $request, $navigation, [
            'warehouse' => null,
            'isFirst' => ! Warehouse::query()->exists(),
        ]);
    }

    public function store(Request $request, CreateWarehouse $createWarehouse): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(), $this->messages());
        $input['is_default'] = $request->boolean('is_default');

        try {
            $warehouse = $createWarehouse($input);
        } catch (WarehouseCodeTaken|UniqueConstraintViolationException) {
            return $this->codeTaken($input);
        }

        return redirect(self::LIST_URL)
            ->with('status', "Entrepôt {$warehouse->code} « {$warehouse->name} » créé.");
    }

    public function edit(string $warehouse, Request $request, Navigation $navigation): View|RedirectResponse
    {
        $found = Warehouse::query()->find($warehouse);

        if (! $found instanceof Warehouse) {
            return $this->notFound();
        }

        return $this->page('afree_inventory::warehouses.form', $request, $navigation, [
            'warehouse' => $found,
            'isFirst' => false,
        ]);
    }

    public function update(string $warehouse, Request $request, UpdateWarehouse $updateWarehouse): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(), $this->messages());

        // Une case décochée n'est pas envoyée : on ne retire jamais le statut
        // « par défaut » ici, on le donne seulement (le cas d'usage garde un seul défaut).
        if ($request->boolean('is_default')) {
            $input['is_default'] = true;
        }

        try {
            $updated = $updateWarehouse($warehouse, $input);
        } catch (ModelNotFoundException) {
            return $this->notFound();
        } catch (WarehouseCodeTaken|UniqueConstraintViolationException) {
            return $this->codeTaken($input);
        }

        return redirect(self::LIST_URL)
            ->with('status', "Entrepôt {$updated->code} enregistré.");
    }

    public function archive(string $warehouse, ArchiveWarehouse $archiveWarehouse): RedirectResponse
    {
        $found = Warehouse::query()->find($warehouse);

        if (! $found instanceof Warehouse) {
            return $this->notFound();
        }

        $archiveWarehouse($found->id);

        return redirect(self::LIST_URL)
            ->with('status', "Entrepôt {$found->code} archivé. Son historique est conservé.");
    }

    /** @return array<string, list<string>> */
    private function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:32', 'regex:/^[A-Za-z0-9_-]+$/'],
            'name' => ['required', 'string', 'max:200'],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'code.required' => 'Le code est obligatoire.',
            'code.max' => 'Le code ne peut pas dépasser 32 caractères.',
            'code.regex' => 'Le code accepte seulement des lettres, des chiffres, « - » et « _ » (exemple : DLA-01).',
            'name.required' => 'Le nom est obligatoire.',
            'name.max' => 'Le nom ne peut pas dépasser 200 caractères.',
            'address.max' => "L'adresse ne peut pas dépasser 500 caractères.",
        ];
    }

    /** @param array<string, mixed> $input */
    private function codeTaken(array $input): RedirectResponse
    {
        $code = strtoupper(trim((string) ($input['code'] ?? '')));

        return back()
            ->withInput()
            ->withErrors(['code' => "Le code {$code} est déjà utilisé par un autre entrepôt actif."]);
    }

    private function notFound(): RedirectResponse
    {
        return redirect(self::LIST_URL)
            ->with('error', 'Entrepôt introuvable dans votre organisation.');
    }

    /** @param array<string, mixed> $data */
    private function page(string $name, Request $request, Navigation $navigation, array $data): View
    {
        $user = $request->user();

        if ($user === null) {
            throw new AuthenticationException;
        }

        /** @var view-string $view */
        $view = $name;

        return view($view, ['navigation' => $navigation->for($user), ...$data]);
    }
}
