<?php

declare(strict_types=1);

namespace Afree\Inventory\Application\Receipts;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Inventory\Domain\ExpectedReceiptStatus;
use Afree\Inventory\Domain\Quantity;
use Afree\Inventory\Infrastructure\Models\ExpectedReceipt;
use Afree\Inventory\Infrastructure\Warehouse;
use Illuminate\Validation\ValidationException;

/**
 * Enregistre une marchandise attendue. Le stock réel ne change pas : la quantité
 * compte seulement dans le stock prévisionnel jusqu'à la réception.
 */
final class CreateExpectedReceipt
{
    public function __construct(private readonly AuditTrail $audit) {}

    /**
     * @param  array{warehouse_id: string, product_id: string, quantity: string, reference?: string|null, expected_on?: string|null}  $data  validated input
     */
    public function __invoke(array $data, ?string $userId): ExpectedReceipt
    {
        if (! Warehouse::query()->whereKey($data['warehouse_id'])->exists()) {
            throw ValidationException::withMessages(['warehouse_id' => "Cet entrepôt n'existe pas."]);
        }

        $quantity = Quantity::of($data['quantity']);

        if ($quantity->isZero() || $quantity->isNegative()) {
            throw ValidationException::withMessages(['quantity' => 'La quantité attendue doit être supérieure à zéro.']);
        }

        $receipt = ExpectedReceipt::query()->create([
            'warehouse_id' => $data['warehouse_id'],
            'product_id' => $data['product_id'],
            'quantity' => $quantity->format(),
            'reference' => $data['reference'] ?? null,
            'expected_on' => $data['expected_on'] ?? null,
            'status' => ExpectedReceiptStatus::Pending,
            'created_by' => $userId,
        ]);

        $this->audit->record('inventory.expected_receipt.created', 'inventory_expected_receipts', $receipt->id, [
            'after' => ['warehouse_id' => $receipt->warehouse_id, 'product_id' => $receipt->product_id, 'quantity' => $receipt->quantity],
        ]);

        return $receipt;
    }
}
