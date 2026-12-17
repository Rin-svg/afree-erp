<?php

declare(strict_types=1);

namespace Afree\Inventory\Http;

use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Inventory\Application\Adjustments\CancelAdjustment;
use Afree\Inventory\Application\Adjustments\CreateAdjustment;
use Afree\Inventory\Application\Adjustments\StockLevels;
use Afree\Inventory\Application\Adjustments\ValidateAdjustment;
use Afree\Inventory\Domain\AdjustmentClosed;
use Afree\Inventory\Domain\AdjustmentStatus;
use Afree\Inventory\Domain\Quantity;
use Afree\Inventory\Infrastructure\Models\Adjustment;
use Afree\Inventory\Infrastructure\Models\AdjustmentLine;
use Afree\Inventory\Infrastructure\Models\StockLevel;
use Afree\Inventory\Infrastructure\Warehouse;
use DomainException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Écran web des inventaires physiques : feuille de comptage par entrepôt,
 * brouillon, validation (qui corrige le stock) et annulation. Les règles
 * restent dans CreateAdjustment, ValidateAdjustment et CancelAdjustment.
 */
final class StocktakePageController
{
    private const string LIST_URL = '/inventory/stocktakes';

    public function index(Request $request, Navigation $navigation): View
    {
        $status = $request->string('status')->toString();
        $status = in_array($status, ['draft', 'validated', 'cancelled'], true) ? $status : '';

        $adjustments = Adjustment::query()
            ->withCount('lines')
            ->when($status !== '', static fn ($query) => $query->where('status', $status))
            ->latest()
            ->limit(100)
            ->get();

        return $this->page('afree_inventory::stocktakes.index', $request, $navigation, [
            'adjustments' => $adjustments,
            'warehouses' => $this->warehouseNames(true),
            'status' => $status,
            'counts' => [
                'draft' => Adjustment::query()->where('status', AdjustmentStatus::Draft)->count(),
                'validated' => Adjustment::query()->where('status', AdjustmentStatus::Validated)->count(),
                'cancelled' => Adjustment::query()->where('status', AdjustmentStatus::Cancelled)->count(),
            ],
        ]);
    }

    public function create(Request $request, Navigation $navigation): View
    {
        $warehouses = Warehouse::query()->orderByDesc('is_default')->orderBy('code')->get();
        $requested = $request->string('warehouse')->toString();
        $warehouse = $warehouses->firstWhere('id', $requested) ?? $warehouses->first();

        $products = $warehouse === null ? collect() : StockLevel::query()
            ->where('warehouse_id', $warehouse->id)
            ->orderBy('product_id')
            ->limit(500)
            ->get(['product_id', 'quantity_on_hand'])
            ->map(static fn (StockLevel $level): array => [
                'product_id' => (string) $level->getAttribute('product_id'),
                'expected' => Quantity::of((string) $level->getAttribute('quantity_on_hand'))->format(),
            ]);

        return $this->page('afree_inventory::stocktakes.create', $request, $navigation, [
            'warehouses' => $warehouses,
            'warehouse' => $warehouse,
            'products' => $products,
        ]);
    }

    public function store(Request $request, CreateAdjustment $createAdjustment): RedirectResponse
    {
        // Seules les lignes où une quantité a été saisie font partie de l'inventaire.
        $lines = [];

        foreach ((array) $request->input('lines', []) as $line) {
            if (! is_array($line)) {
                continue;
            }

            $counted = trim(str_replace(',', '.', (string) ($line['counted_quantity'] ?? '')));
            $product = trim((string) ($line['product_id'] ?? ''));

            if ($counted === '' && $product === '') {
                continue;
            }

            if ($counted === '' && ($line['extra'] ?? null) === null) {
                continue;
            }

            $lines[] = ['product_id' => $product, 'counted_quantity' => $counted];
        }

        $input = [
            'warehouse_id' => (string) $request->input('warehouse_id', ''),
            'reason' => $request->input('reason'),
            'lines' => $lines,
        ];

        /** @var array{warehouse_id: string, reason?: string|null, lines: list<array{product_id: string, counted_quantity: string}>} $validated */
        $validated = Validator::make($input, [
            'warehouse_id' => ['required', 'uuid'],
            'reason' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1', 'max:500'],
            'lines.*.product_id' => ['required', 'uuid', 'distinct'],
            'lines.*.counted_quantity' => ['required', 'regex:/^\d+(\.\d{1,3})?$/'],
        ], [
            'warehouse_id.required' => "Choisissez l'entrepôt.",
            'warehouse_id.uuid' => "Choisissez l'entrepôt dans la liste.",
            'reason.max' => 'Le motif ne peut pas dépasser 255 caractères.',
            'lines.required' => 'Saisissez la quantité comptée pour au moins un produit.',
            'lines.min' => 'Saisissez la quantité comptée pour au moins un produit.',
            'lines.*.product_id.required' => "L'identifiant du produit ajouté est obligatoire.",
            'lines.*.product_id.uuid' => "L'identifiant du produit ajouté n'est pas valide.",
            'lines.*.product_id.distinct' => 'Un même produit est compté deux fois.',
            'lines.*.counted_quantity.required' => 'Saisissez la quantité comptée du produit ajouté.',
            'lines.*.counted_quantity.regex' => 'Une quantité comptée doit être un nombre positif, avec au plus 3 décimales.',
        ])->validate();

        $adjustment = $createAdjustment($validated, $this->userId($request));

        return redirect(self::LIST_URL.'/'.$adjustment->id)
            ->with('status', 'Inventaire enregistré en brouillon : le stock ne change pas tant qu\'il n\'est pas validé.');
    }

    public function show(string $adjustment, Request $request, Navigation $navigation, StockLevels $stockLevels): View|RedirectResponse
    {
        $found = Adjustment::query()->with('lines')->find($adjustment);

        if (! $found instanceof Adjustment) {
            return $this->notFound();
        }

        $isDraft = $found->status === AdjustmentStatus::Draft;

        $lines = $found->lines->map(static function (AdjustmentLine $line) use ($found, $isDraft, $stockLevels): array {
            $counted = Quantity::of((string) $line->counted_quantity);

            // Brouillon : écart prévu avec le stock actuel. Validé : écart figé.
            $expected = $isDraft
                ? Quantity::of($stockLevels->quantityOnHand($line->product_id, $found->warehouse_id))
                : ($line->expected_quantity === null ? null : Quantity::of((string) $line->expected_quantity));
            $difference = $isDraft
                ? ($expected === null ? null : $counted->minus($expected))
                : ($line->difference === null ? null : Quantity::of((string) $line->difference));

            return [
                'product_id' => $line->product_id,
                'expected' => $expected?->format(),
                'counted' => $counted->format(),
                'difference' => $difference?->format(),
                'direction' => $difference === null || $difference->isZero() ? 'none' : ($difference->isNegative() ? 'down' : 'up'),
            ];
        });

        return $this->page('afree_inventory::stocktakes.show', $request, $navigation, [
            'adjustment' => $found,
            'warehouse' => $this->warehouseNames(true)[$found->warehouse_id] ?? 'Entrepôt archivé',
            'lines' => $lines,
            'isDraft' => $isDraft,
        ]);
    }

    public function validateStocktake(string $adjustment, Request $request, ValidateAdjustment $validateAdjustment): RedirectResponse
    {
        try {
            $validated = $validateAdjustment($adjustment, $this->userId($request));
        } catch (ModelNotFoundException) {
            return $this->notFound();
        } catch (AdjustmentClosed) {
            return redirect(self::LIST_URL.'/'.$adjustment)->with('error', 'Cet inventaire est déjà validé ou annulé.');
        } catch (DomainException) {
            return redirect(self::LIST_URL.'/'.$adjustment)
                ->with('error', 'Validation impossible : une partie du stock à retirer est réservée pour des commandes.');
        }

        $changes = $validated->lines->filter(
            static fn (AdjustmentLine $line): bool => $line->difference !== null && ! Quantity::of((string) $line->difference)->isZero(),
        )->count();

        return redirect(self::LIST_URL.'/'.$adjustment)
            ->with('status', "Inventaire validé : {$changes} écart(s) enregistré(s), le stock réel est corrigé.");
    }

    public function cancel(string $adjustment, CancelAdjustment $cancelAdjustment): RedirectResponse
    {
        try {
            $cancelAdjustment($adjustment);
        } catch (ModelNotFoundException) {
            return $this->notFound();
        } catch (AdjustmentClosed) {
            return redirect(self::LIST_URL.'/'.$adjustment)->with('error', 'Cet inventaire est déjà validé ou annulé.');
        }

        return redirect(self::LIST_URL.'/'.$adjustment)
            ->with('status', 'Inventaire annulé : le stock n\'a pas été modifié.');
    }

    /** @return array<string, string> */
    private function warehouseNames(bool $withArchived): array
    {
        $query = $withArchived ? Warehouse::withTrashed() : Warehouse::query();

        return $query->get()->mapWithKeys(static fn (Warehouse $warehouse): array => [
            $warehouse->id => $warehouse->code.' · '.$warehouse->name,
        ])->all();
    }

    private function notFound(): RedirectResponse
    {
        return redirect(self::LIST_URL)->with('error', 'Inventaire introuvable dans votre organisation.');
    }

    private function userId(Request $request): ?string
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id === null ? null : (string) $id;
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
