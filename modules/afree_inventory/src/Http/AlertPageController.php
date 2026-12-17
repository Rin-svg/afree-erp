<?php

declare(strict_types=1);

namespace Afree\Inventory\Http;

use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Inventory\Application\Alerts\AvailableStock;
use Afree\Inventory\Application\Alerts\RemoveStockThreshold;
use Afree\Inventory\Application\Alerts\SetStockThreshold;
use Afree\Inventory\Domain\Quantity;
use Afree\Inventory\Infrastructure\Models\StockLevel;
use Afree\Inventory\Infrastructure\Models\StockThreshold;
use Afree\Inventory\Infrastructure\Warehouse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Écran web des alertes de stock : produits sous leur minimum et gestion des
 * seuils. Les règles (une alerte par passage sous le seuil) restent dans les
 * cas d'usage SetStockThreshold, RemoveStockThreshold et CheckStockLevel.
 */
final class AlertPageController
{
    private const string PAGE_URL = '/inventory/alerts';

    public function index(Request $request, Navigation $navigation, AvailableStock $availableStock): View
    {
        $user = $request->user();

        if ($user === null) {
            throw new AuthenticationException;
        }

        $warehouseFilter = $request->string('warehouse')->trim()->toString();

        $warehouses = Warehouse::query()->orderByDesc('is_default')->orderBy('code')->get();
        $names = $warehouses->mapWithKeys(static fn (Warehouse $warehouse): array => [
            $warehouse->id => $warehouse->code.' · '.$warehouse->name,
        ])->all();

        $thresholds = StockThreshold::query()
            ->when(
                $warehouseFilter !== '' && isset($names[$warehouseFilter]),
                static fn ($query) => $query->where('warehouse_id', $warehouseFilter),
            )
            ->orderByDesc('is_below')
            ->orderBy('warehouse_id')
            ->orderBy('product_id')
            ->limit(200)
            ->get();

        $rows = $thresholds->map(function (StockThreshold $threshold) use ($availableStock, $names): array {
            $minimum = Quantity::of((string) $threshold->minimum_quantity);
            $available = Quantity::of($availableStock->available($threshold->warehouse_id, $threshold->product_id));
            $missing = $minimum->minus($available);

            return [
                'id' => $threshold->id,
                'warehouse_id' => $threshold->warehouse_id,
                'warehouse' => $names[$threshold->warehouse_id] ?? 'Entrepôt archivé',
                'product_id' => $threshold->product_id,
                'minimum' => $minimum->format(),
                'available' => $available->format(),
                'missing' => $missing->isNegative() || $missing->isZero() ? null : $missing->format(),
                'is_below' => $threshold->is_below,
                'alerted_at' => $threshold->last_alerted_at?->format('d/m/Y H:i'),
            ];
        });

        // Produits déjà en stock : proposés dans le formulaire pour éviter de
        // recopier un identifiant à la main.
        $knownProducts = StockLevel::query()
            ->select('product_id')
            ->distinct()
            ->orderBy('product_id')
            ->limit(200)
            ->pluck('product_id')
            ->map(static fn (mixed $id): string => (string) $id)
            ->all();

        $editing = $rows->firstWhere('id', $request->string('edit')->toString());

        /** @var view-string $view */
        $view = 'afree_inventory::alerts';

        return view($view, [
            'navigation' => $navigation->for($user),
            'alerts' => $rows->where('is_below', true)->values(),
            'thresholds' => $rows,
            'warehouses' => $warehouses,
            'warehouseFilter' => $warehouseFilter,
            'knownProducts' => $knownProducts,
            'editing' => $editing,
            'counts' => [
                'alerts' => StockThreshold::query()->where('is_below', true)->count(),
                'thresholds' => StockThreshold::query()->count(),
            ],
        ]);
    }

    public function store(Request $request, SetStockThreshold $setStockThreshold): RedirectResponse
    {
        /** @var array{warehouse_id: string, product_id: string, minimum_quantity: string} $input */
        $input = $request->validate([
            'warehouse_id' => ['required', 'uuid'],
            'product_id' => ['required', 'uuid'],
            'minimum_quantity' => ['required', 'regex:/^\d+([.,]\d{1,3})?$/'],
        ], [
            'warehouse_id.required' => "Choisissez l'entrepôt.",
            'warehouse_id.uuid' => "Choisissez l'entrepôt dans la liste.",
            'product_id.required' => "L'identifiant du produit est obligatoire.",
            'product_id.uuid' => "L'identifiant du produit n'est pas valide (format attendu : 01a2…-….).",
            'minimum_quantity.required' => 'Le stock minimum est obligatoire.',
            'minimum_quantity.regex' => 'Le stock minimum doit être un nombre positif, avec au plus 3 décimales (exemple : 10 ou 12,5).',
        ]);

        $minimum = str_replace(',', '.', $input['minimum_quantity']);
        $threshold = $setStockThreshold($input['warehouse_id'], $input['product_id'], $minimum);
        $display = Quantity::of($minimum)->format();

        $message = $threshold->wasRecentlyCreated
            ? "Seuil enregistré : minimum {$display}."
            : "Seuil modifié : minimum {$display}.";

        if ($threshold->is_below) {
            $message .= ' Ce produit est déjà sous son minimum : une alerte a été envoyée.';
        }

        return redirect(self::PAGE_URL)->with('status', $message);
    }

    public function destroy(string $threshold, RemoveStockThreshold $removeStockThreshold): RedirectResponse
    {
        try {
            $removeStockThreshold($threshold);
        } catch (ModelNotFoundException) {
            return redirect(self::PAGE_URL)->with('error', 'Seuil introuvable dans votre organisation.');
        }

        return redirect(self::PAGE_URL)->with('status', 'Seuil supprimé : ce produit ne sera plus surveillé.');
    }
}
