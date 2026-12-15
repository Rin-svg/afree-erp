<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Purchase\Domain\PurchaseConflict;
use Afree\Purchase\Infrastructure\PurchaseOrder;
use Illuminate\Database\ConnectionInterface;

/**
 * Updates the editable fields of a draft purchase order: supplier, expected
 * date and notes. Once submitted, the order header is read-only.
 */
final class UpdatePurchaseOrder
{
    private const array EDITABLE = ['supplier_id', 'expected_date', 'notes'];

    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly PurchaseRecords $records,
        private readonly SupplierCheck $suppliers,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input (partial) */
    public function __invoke(string $orderId, array $data): PurchaseOrder
    {
        return $this->database->transaction(function () use ($orderId, $data): PurchaseOrder {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->isEditable()) {
                throw PurchaseConflict::order($order->id, $order->status, 'update');
            }

            $changes = array_intersect_key($data, array_flip(self::EDITABLE));

            if (array_key_exists('supplier_id', $changes)) {
                $supplierId = is_string($changes['supplier_id']) ? $changes['supplier_id'] : '';
                $changes['supplier_id'] = $this->suppliers->assertActiveSupplier($supplierId)->id;
            }

            if (array_key_exists('expected_date', $changes)) {
                $date = $changes['expected_date'];
                $changes['expected_date'] = is_string($date) && $date !== '' ? $date : null;
            }

            $before = $order->only(array_keys($changes));
            $order->fill($changes);

            if ($order->isDirty()) {
                $order->save();

                $this->audit->record('purchase.order.updated', 'afreepurchase_order', $order->id, [
                    'before' => $before,
                    'after' => $order->only(array_keys($changes)),
                ]);
            }

            return $order;
        });
    }
}
