<?php

declare(strict_types=1);

namespace Afree\Inventory\Http;

use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Catalog\Contracts\Services\ProductQuery;
use Afree\Inventory\Application\ArchiveWarehouse;
use Afree\Inventory\Application\CreateWarehouse;
use Afree\Inventory\Application\Movements\RecordStockMovement;
use Afree\Inventory\Domain\MovementType;
use Afree\Inventory\Domain\WarehouseCodeTaken;
use Afree\Inventory\Infrastructure\Models\StockLevel;
use Afree\Inventory\Infrastructure\Models\StockMovement;
use Afree\Inventory\Infrastructure\Warehouse;
use DomainException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

/** Écrans web des stocks : entrepôts, stock par produit et mouvements. */
final class InventoryWebController
{
    public function warehouses(Request $request, Navigation $navigation): View
    {
        $warehouses = Warehouse::query()
            ->orderByDesc('is_default')
            ->orderBy('code')
            ->get();

        /** @var view-string $view */
        $view = 'afree_inventory::warehouses';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'warehouses' => $warehouses,
        ]);
    }

    public function storeWarehouse(Request $request, CreateWarehouse $createWarehouse): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'code' => ['required', 'string', 'max:32', 'regex:/^[A-Za-z0-9_-]+$/'],
            'name' => ['required', 'string', 'max:200'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        try {
            $createWarehouse($input);
        } catch (WarehouseCodeTaken) {
            return back()->withInput()->withErrors(['warehouse' => 'Ce code d’entrepôt est déjà utilisé.']);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->withErrors(['warehouse' => 'Impossible de créer l’entrepôt. Vérifiez les informations saisies.']);
        }

        return redirect()->route('inventory.web.warehouses')->with('status', 'Entrepôt créé.');
    }

    public function destroyWarehouse(string $warehouse, ArchiveWarehouse $archiveWarehouse): RedirectResponse
    {
        try {
            $archiveWarehouse($warehouse);
        } catch (ModelNotFoundException) {
            return redirect()->route('inventory.web.warehouses')->with('error', 'Entrepôt introuvable dans votre organisation.');
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('inventory.web.warehouses')->with('error', 'Impossible d’archiver cet entrepôt.');
        }

        return redirect()->route('inventory.web.warehouses')->with('status', 'Entrepôt archivé.');
    }

    public function stock(Request $request, Navigation $navigation, ProductQuery $products): View
    {
        $warehouseId = $request->string('warehouse_id')->toString();

        $levels = StockLevel::query()
            ->select(['product_id', 'warehouse_id', 'quantity_on_hand', 'quantity_reserved'])
            ->selectRaw('(quantity_on_hand - quantity_reserved) as quantity_available')
            ->when($warehouseId !== '', static fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->orderBy('product_id')
            ->orderBy('warehouse_id')
            ->limit(200)
            ->get();

        $productIndex = collect($products->getByIds($levels->pluck('product_id')->unique()->values()->all()))->keyBy('id');
        $warehouseIndex = Warehouse::query()->get()->keyBy('id');

        /** @var view-string $view */
        $view = 'afree_inventory::stock';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'levels' => $levels,
            'productIndex' => $productIndex,
            'warehouseIndex' => $warehouseIndex,
            'warehouseId' => $warehouseId,
        ]);
    }

    public function movements(Request $request, Navigation $navigation, ProductQuery $products): View
    {
        $movements = StockMovement::query()
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        $productIndex = collect($products->getByIds($movements->pluck('product_id')->unique()->values()->all()))->keyBy('id');
        $warehouseIndex = Warehouse::query()->get()->keyBy('id');

        /** @var view-string $view */
        $view = 'afree_inventory::movements';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'movements' => $movements,
            'products' => $products->search(null, 100),
            'warehouses' => Warehouse::query()->orderByDesc('is_default')->orderBy('code')->get(),
            'productIndex' => $productIndex,
            'warehouseIndex' => $warehouseIndex,
        ]);
    }

    public function storeMovement(Request $request, RecordStockMovement $recordMovement): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'product_id' => ['required', 'uuid'],
            'warehouse_id' => ['required', 'uuid'],
            'type' => ['required', 'string', 'in:in,out,adjustment,transfer_in,transfer_out'],
            'quantity' => ['required', 'numeric', 'gt:0'],
        ]);

        $quantity = number_format((float) $input['quantity'], 3, '.', '');

        try {
            $recordMovement->handle(
                productId: (string) $input['product_id'],
                warehouseId: (string) $input['warehouse_id'],
                type: MovementType::from((string) $input['type']),
                quantity: $quantity,
                sourceType: 'manual',
                userId: (string) $request->user()->getAuthIdentifier(),
            );
        } catch (InvalidArgumentException) {
            return back()->withInput()->withErrors(['movement' => 'Quantité invalide : indiquez un nombre positif.']);
        } catch (DomainException $exception) {
            if (str_contains($exception->getMessage(), 'insufficient_stock')) {
                return back()->withInput()->withErrors(['movement' => 'Stock insuffisant pour cette sortie.']);
            }

            return back()->withInput()->withErrors(['movement' => 'Mouvement impossible dans l’état actuel du stock.']);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->withErrors(['movement' => 'Le mouvement n’a pas pu être enregistré.']);
        }

        return redirect()->route('inventory.web.movements')->with('status', 'Mouvement de stock enregistré.');
    }

    /**
     * @return list<\Afree\Base\Contracts\Navigation\MenuItem>
     */
    private function navigation(Request $request, Navigation $navigation): array
    {
        $user = $request->user();
        if ($user === null) {
            throw new AuthenticationException;
        }

        /** @var list<\Afree\Base\Contracts\Navigation\MenuItem> $items */
        $items = $navigation->for($user);

        return $items;
    }
}
