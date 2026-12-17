<?php

declare(strict_types=1);

namespace Afree\Inventory\Http;

use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Inventory\Application\Forecast\StockForecast;
use Afree\Inventory\Application\Receipts\CancelExpectedReceipt;
use Afree\Inventory\Application\Receipts\CreateExpectedReceipt;
use Afree\Inventory\Application\Receipts\ReceiveExpectedReceipt;
use Afree\Inventory\Domain\ExpectedReceiptClosed;
use Afree\Inventory\Domain\ExpectedReceiptStatus;
use Afree\Inventory\Domain\Quantity;
use Afree\Inventory\Infrastructure\Models\ExpectedReceipt;
use Afree\Inventory\Infrastructure\Models\StockLevel;
use Afree\Inventory\Infrastructure\Models\StockThreshold;
use Afree\Inventory\Infrastructure\Warehouse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Écran « Stock prévisionnel » : ce qu'on aura une fois reçues les marchandises
 * attendues, comparé au seuil minimum, et gestion des réceptions attendues.
 *
 * prévisionnel = en stock − réservé (commandes clients) + à recevoir
 */
final class ForecastPageController
{
    private const string PAGE_URL = '/inventory/forecast';

    public function index(Request $request, Navigation $navigation, StockForecast $stockForecast): View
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
        $filter = $warehouseFilter !== '' && isset($names[$warehouseFilter]) ? $warehouseFilter : null;

        /** @var array<string, array{warehouse_id: string, product_id: string, on_hand: Quantity, reserved: Quantity, incoming: Quantity, minimum: Quantity|null}> $rows */
        $rows = [];
        $row = static function (string $warehouseId, string $productId) use (&$rows): string {
            $key = $warehouseId.'|'.$productId;
            $rows[$key] ??= [
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'on_hand' => Quantity::zero(),
                'reserved' => Quantity::zero(),
                'incoming' => Quantity::zero(),
                'minimum' => null,
            ];

            return $key;
        };

        foreach (StockLevel::query()->when($filter !== null, static fn ($query) => $query->where('warehouse_id', $filter))->get() as $level) {
            $key = $row((string) $level->getAttribute('warehouse_id'), (string) $level->getAttribute('product_id'));
            $rows[$key]['on_hand'] = Quantity::of((string) $level->getAttribute('quantity_on_hand'));
            $rows[$key]['reserved'] = Quantity::of((string) $level->getAttribute('quantity_reserved'));
        }

        $pending = ExpectedReceipt::query()
            ->where('status', ExpectedReceiptStatus::Pending)
            ->when($filter !== null, static fn ($query) => $query->where('warehouse_id', $filter))
            ->orderByRaw('expected_on is null')
            ->orderBy('expected_on')
            ->orderBy('created_at')
            ->get();

        foreach ($pending as $receipt) {
            $key = $row($receipt->warehouse_id, $receipt->product_id);
            $rows[$key]['incoming'] = $rows[$key]['incoming']->plus(Quantity::of((string) $receipt->quantity));
        }

        foreach (StockThreshold::query()->when($filter !== null, static fn ($query) => $query->where('warehouse_id', $filter))->get() as $threshold) {
            $key = $row($threshold->warehouse_id, $threshold->product_id);
            $rows[$key]['minimum'] = Quantity::of((string) $threshold->minimum_quantity);
        }

        $forecast = collect($rows)->map(static function (array $data) use ($names): array {
            $available = $data['on_hand']->minus($data['reserved']);
            $projected = $available->plus($data['incoming']);
            $toOrder = $data['minimum']?->minus($projected);

            $state = match (true) {
                $projected->isNegative() || $projected->isZero() => 'rupture',
                $toOrder !== null && ! $toOrder->isNegative() && ! $toOrder->isZero() => 'below',
                default => 'ok',
            };

            return [
                'product_id' => $data['product_id'],
                'warehouse' => $names[$data['warehouse_id']] ?? 'Entrepôt archivé',
                'on_hand' => $data['on_hand']->format(),
                'reserved' => $data['reserved']->format(),
                'available' => $available->format(),
                'incoming' => $data['incoming']->format(),
                'projected' => $projected->format(),
                'minimum' => $data['minimum']?->format(),
                // Quantité à commander pour revenir au minimum (ou à zéro sans seuil).
                'to_order' => $state === 'ok' ? null : ($data['minimum'] ?? Quantity::zero())->minus($projected)->format(),
                'state' => $state,
                'rank' => ['rupture' => 0, 'below' => 1, 'ok' => 2][$state],
            ];
        })->sortBy([['rank', 'asc'], ['warehouse', 'asc'], ['product_id', 'asc']])->values();

        $recent = ExpectedReceipt::query()
            ->where('status', '!=', ExpectedReceiptStatus::Pending)
            ->latest('updated_at')
            ->limit(10)
            ->get();

        $knownProducts = StockLevel::query()->select('product_id')->distinct()->orderBy('product_id')->limit(200)
            ->pluck('product_id')->map(static fn (mixed $id): string => (string) $id)->all();

        /** @var view-string $view */
        $view = 'afree_inventory::forecast';

        return view($view, [
            'navigation' => $navigation->for($user),
            'forecast' => $forecast,
            'businessForecast' => $stockForecast->all(),
            'pending' => $pending,
            'recent' => $recent,
            'names' => $names,
            'warehouses' => $warehouses,
            'warehouseFilter' => $filter ?? '',
            'knownProducts' => $knownProducts,
            'counts' => [
                'rupture' => $forecast->where('state', 'rupture')->count(),
                'below' => $forecast->where('state', 'below')->count(),
                'pending' => $pending->count(),
            ],
        ]);
    }

    public function store(Request $request, CreateExpectedReceipt $createExpectedReceipt): RedirectResponse
    {
        $request->merge(['quantity' => str_replace(',', '.', (string) $request->input('quantity', ''))]);

        /** @var array{warehouse_id: string, product_id: string, quantity: string, reference?: string|null, expected_on?: string|null} $input */
        $input = $request->validate([
            'warehouse_id' => ['required', 'uuid'],
            'product_id' => ['required', 'uuid'],
            'quantity' => ['required', 'regex:/^\d+(\.\d{1,3})?$/'],
            'reference' => ['nullable', 'string', 'max:64'],
            'expected_on' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'warehouse_id.required' => "Choisissez l'entrepôt.",
            'warehouse_id.uuid' => "Choisissez l'entrepôt dans la liste.",
            'product_id.required' => "L'identifiant du produit est obligatoire.",
            'product_id.uuid' => "L'identifiant du produit n'est pas valide.",
            'quantity.required' => 'La quantité attendue est obligatoire.',
            'quantity.regex' => 'La quantité attendue doit être un nombre positif, avec au plus 3 décimales.',
            'reference.max' => 'La référence ne peut pas dépasser 64 caractères.',
            'expected_on.date_format' => 'La date prévue n\'est pas valide.',
        ]);

        $receipt = $createExpectedReceipt($input, $this->userId($request));

        return redirect(self::PAGE_URL)->with(
            'status',
            'Réception attendue enregistrée : '.Quantity::of((string) $receipt->quantity)->format().' à recevoir. Le stock réel ne change qu\'à la réception.',
        );
    }

    public function receive(string $receipt, Request $request, ReceiveExpectedReceipt $receiveExpectedReceipt): RedirectResponse
    {
        try {
            $received = $receiveExpectedReceipt($receipt, $this->userId($request));
        } catch (ModelNotFoundException) {
            return $this->notFound();
        } catch (ExpectedReceiptClosed) {
            return redirect(self::PAGE_URL)->with('error', 'Cette réception est déjà reçue ou annulée.');
        }

        return redirect(self::PAGE_URL)->with(
            'status',
            'Marchandise réceptionnée : '.Quantity::of((string) $received->quantity)->format().' entrée(s) en stock.',
        );
    }

    public function cancel(string $receipt, CancelExpectedReceipt $cancelExpectedReceipt): RedirectResponse
    {
        try {
            $cancelExpectedReceipt($receipt);
        } catch (ModelNotFoundException) {
            return $this->notFound();
        } catch (ExpectedReceiptClosed) {
            return redirect(self::PAGE_URL)->with('error', 'Cette réception est déjà reçue ou annulée.');
        }

        return redirect(self::PAGE_URL)->with('status', 'Réception attendue annulée : elle ne compte plus dans le prévisionnel.');
    }

    private function notFound(): RedirectResponse
    {
        return redirect(self::PAGE_URL)->with('error', 'Réception introuvable dans votre organisation.');
    }

    private function userId(Request $request): ?string
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id === null ? null : (string) $id;
    }
}
