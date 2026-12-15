<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Billing\Domain\BillingConflict;
use Afree\Billing\Infrastructure\BillingOrder;
use Illuminate\Database\ConnectionInterface;

/**
 * Updates the editable fields of a draft billing order: supplier, expected
 * date and notes. Once submitted, the order header is read-only.
 */
final class UpdateBillingOrder
{
    private const array EDITABLE = ['supplier_id', 'expected_date', 'notes'];

    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly BillingRecords $records,
        private readonly SupplierCheck $suppliers,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input (partial) */
    public function __invoke(string $orderId, array $data): BillingOrder
    {
        return $this->database->transaction(function () use ($orderId, $data): BillingOrder {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->isEditable()) {
                throw BillingConflict::order($order->id, $order->status, 'update');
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

                $this->audit->record('billing.order.updated', 'afreebilling_order', $order->id, [
                    'before' => $before,
                    'after' => $order->only(array_keys($changes)),
                ]);
            }

            return $order;
        });
    }
}
