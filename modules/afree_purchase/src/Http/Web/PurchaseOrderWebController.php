<?php

declare(strict_types=1);

namespace Afree\Purchase\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Catalog\Contracts\Services\ProductQuery;
use Afree\Inventory\Contracts\WarehouseDirectory;
use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Purchase\Application\Orders\ApprovePurchaseOrder;
use Afree\Purchase\Application\Orders\CancelPurchaseOrder;
use Afree\Purchase\Application\Orders\CreatePurchaseOrder;
use Afree\Purchase\Application\Receipts\RecordGoodsReceipt;
use Afree\Purchase\Domain\PurchaseOrderStatus;
use Afree\Purchase\Infrastructure\PurchaseOrder;
use DomainException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Écrans web des commandes d'achat : liste, création, approbation, annulation, réception. */
final class PurchaseOrderWebController
{
    public function index(Request $request, Navigation $navigation, Authorizer $authorizer): View
    {
        $orgId = $this->organizationId($request);

        $orders = PurchaseOrder::query()
            ->with('lines')
            ->where('organization_id', $orgId)
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        /** @var view-string $view */
        $view = 'afree_purchase::orders.index';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'orders' => $orders,
        ]);
    }

    public function create(
        Request $request,
        Navigation $navigation,
        Authorizer $authorizer,
        PartnerDirectory $partners,
        ProductQuery $products,
    ): View {
        /** @var view-string $view */
        $view = 'afree_purchase::orders.create';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'suppliers' => $partners->searchSuppliers(null, 100),
            'products' => $products->search(null, 100),
        ]);
    }

    public function store(
        Request $request,
        CreatePurchaseOrder $createOrder,
        PartnerDirectory $partners,
    ): RedirectResponse {
        $validator = Validator::make($request->all(), [
            'reference' => ['required', 'string', 'max:32'],
            'supplier_id' => ['required', 'uuid'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
            'expected_delivery_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array'],
            'lines.*.product_id' => ['nullable', 'string'],
            'lines.*.description' => ['nullable', 'string', 'max:500'],
            'lines.*.quantity_ordered' => ['nullable', 'numeric'],
            'lines.*.unit_price' => ['nullable', 'numeric'],
        ]);

        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        /** @var array<string, mixed> $input */
        $input = $validator->validated();

        $supplier = $partners->lookup((string) $input['supplier_id']);
        if ($supplier === null) {
            throw ValidationException::withMessages(['supplier_id' => 'Fournisseur introuvable dans votre organisation.']);
        }

        /** @var array<int, array<string, mixed>> $rawLines */
        $rawLines = is_array($input['lines'] ?? null) ? $input['lines'] : [];
        $lines = [];
        $index = 0;

        foreach ($rawLines as $rawLine) {
            $description = trim((string) ($rawLine['description'] ?? ''));
            $quantity = trim((string) ($rawLine['quantity_ordered'] ?? ''));
            $price = trim((string) ($rawLine['unit_price'] ?? ''));
            $productId = trim((string) ($rawLine['product_id'] ?? ''));

            if ($description === '' && $quantity === '' && $price === '') {
                continue;
            }

            if ($description === '') {
                return back()->withInput()->withErrors(['lines' => 'Ligne '.($index + 1).' : indiquez une désignation.']);
            }
            if ($quantity === '' || (float) $quantity <= 0) {
                return back()->withInput()->withErrors(['lines' => 'Ligne '.($index + 1).' : la quantité doit être supérieure à zéro.']);
            }
            if ($price === '' || (float) $price < 0) {
                return back()->withInput()->withErrors(['lines' => 'Ligne '.($index + 1).' : le prix unitaire est obligatoire et positif.']);
            }

            $lines[] = [
                'product_id' => $productId !== '' ? $productId : null,
                'description' => $description,
                'quantity_ordered' => $quantity,
                'unit_price' => $price,
            ];
            $index++;
        }

        if ($lines === []) {
            return back()->withInput()->withErrors(['lines' => 'Ajoutez au moins une ligne à la commande.']);
        }

        try {
            $order = $createOrder->handle(
                organizationId: $this->organizationId($request),
                reference: (string) $input['reference'],
                supplierId: $supplier->id,
                supplierName: $supplier->name,
                currency: (string) $input['currency'],
                lines: $lines,
                expectedDeliveryOn: isset($input['expected_delivery_on']) ? (string) $input['expected_delivery_on'] : null,
                notes: isset($input['notes']) ? (string) $input['notes'] : null,
                createdBy: (string) $request->user()?->getAuthIdentifier(),
            );
        } catch (InvalidArgumentException|DomainException $e) {
            return back()->withInput()->withErrors(['purchase' => $e->getMessage()]);
        }

        return redirect()
            ->route('purchase.orders.show', ['order' => $order->id])
            ->with('status', 'Commande d’achat créée en brouillon.');
    }

    public function show(
        Request $request,
        string $order,
        Navigation $navigation,
        Authorizer $authorizer,
        PartnerDirectory $partners,
        ?WarehouseDirectory $warehouses = null,
    ): View {
        $found = PurchaseOrder::query()
            ->with(['lines', 'receipts.lines'])
            ->where('organization_id', $this->organizationId($request))
            ->first();

        if ($found === null) {
            throw new NotFoundHttpException('Commande d’achat introuvable.');
        }

        /** @var view-string $view */
        $view = 'afree_purchase::orders.show';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'order' => $found,
            'supplier' => $partners->lookup($found->supplier_id),
            'warehouses' => $warehouses?->all() ?? [],
            'isCreator' => $found->created_by !== null && $found->created_by === (string) $request->user()?->getAuthIdentifier(),
        ]);
    }

    public function approve(
        Request $request,
        string $order,
        ApprovePurchaseOrder $approveOrder,
    ): RedirectResponse {
        try {
            $approveOrder->handle(
                organizationId: $this->organizationId($request),
                orderId: $order,
                approvedBy: (string) $request->user()?->getAuthIdentifier(),
            );
        } catch (DomainException $e) {
            return back()->withErrors(['purchase' => $this->domainMessage($e)]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            throw new NotFoundHttpException('Commande d’achat introuvable.');
        }

        return redirect()
            ->route('purchase.orders.show', ['order' => $order])
            ->with('status', 'Commande d’achat approuvée.');
    }

    public function cancel(
        Request $request,
        string $order,
        CancelPurchaseOrder $cancelOrder,
    ): RedirectResponse {
        /** @var array{reason?: string|null} $input */
        $input = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        try {
            $cancelOrder->handle(
                organizationId: $this->organizationId($request),
                orderId: $order,
                reason: isset($input['reason']) ? (string) $input['reason'] : null,
            );
        } catch (DomainException $e) {
            return back()->withErrors(['purchase' => $this->domainMessage($e)]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            throw new NotFoundHttpException('Commande d’achat introuvable.');
        }

        return redirect()
            ->route('purchase.orders.show', ['order' => $order])
            ->with('status', 'Commande d’achat annulée.');
    }

    public function receive(
        Request $request,
        string $order,
        RecordGoodsReceipt $recordReceipt,
    ): RedirectResponse {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'reference' => ['required', 'string', 'max:32'],
            'received_on' => ['required', 'date'],
            'warehouse_id' => ['nullable', 'uuid'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.order_line_id' => ['required', 'uuid'],
            'lines.*.quantity_received' => ['required', 'numeric', 'gte:0'],
        ]);

        $receivedLines = [];
        foreach ($input['lines'] as $line) {
            if ((float) $line['quantity_received'] <= 0) {
                continue;
            }
            $receivedLines[] = [
                'order_line_id' => (string) $line['order_line_id'],
                'quantity_received' => (string) $line['quantity_received'],
            ];
        }

        if ($receivedLines === []) {
            return back()->withInput()->withErrors(['lines' => 'Indiquez au moins une quantité reçue.']);
        }

        try {
            $recordReceipt->handle(
                organizationId: $this->organizationId($request),
                orderId: $order,
                reference: (string) $input['reference'],
                receivedOn: (string) $input['received_on'],
                receivedLines: $receivedLines,
                warehouseId: isset($input['warehouse_id']) ? (string) $input['warehouse_id'] : '',
                receivedBy: (string) $request->user()?->getAuthIdentifier(),
                notes: isset($input['notes']) ? (string) $input['notes'] : null,
            );
        } catch (InvalidArgumentException|DomainException $e) {
            return back()->withInput()->withErrors(['purchase' => $this->domainMessage($e)]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            throw new NotFoundHttpException('Commande d’achat introuvable.');
        }

        return redirect()
            ->route('purchase.orders.show', ['order' => $order])
            ->with('status', 'Réception enregistrée.');
    }

    private function organizationId(Request $request): string
    {
        $user = $request->user();
        if ($user === null) {
            throw new AuthenticationException;
        }

        return (string) $user->organization_id;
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

    /** @return array{read: bool, create: bool, approve: bool, cancel: bool, receive: bool} */
    private function abilities(Request $request, Authorizer $authorizer): array
    {
        $user = $request->user();

        return [
            'read' => $authorizer->allows($user, 'purchase.order.read'),
            'create' => $authorizer->allows($user, 'purchase.order.create'),
            'approve' => $authorizer->allows($user, 'purchase.order.approve'),
            'cancel' => $authorizer->allows($user, 'purchase.order.cancel'),
            'receive' => $authorizer->allows($user, 'purchase.receipt.create'),
        ];
    }

    private function domainMessage(DomainException $e): string
    {
        $message = $e->getMessage();

        if (str_contains($message, 'creator')) {
            return 'Le créateur de la commande ne peut pas l’approuver. Demandez à un autre utilisateur.';
        }
        if (str_contains($message, 'partially received')) {
            return 'Cette commande a déjà été partiellement reçue : elle ne peut plus être annulée.';
        }
        if (str_contains($message, 'final status')) {
            return 'Cette commande est terminée ou annulée : elle ne peut plus être modifiée.';
        }
        if (str_contains($message, 'Cannot approve')) {
            return 'Cette commande ne peut pas être approuvée dans son état actuel.';
        }

        return $message;
    }
}
