<?php

declare(strict_types=1);

namespace Afree\Inventory\Application\Receipts;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Inventory\Application\Movements\RecordStockMovement;
use Afree\Inventory\Domain\ExpectedReceiptClosed;
use Afree\Inventory\Domain\ExpectedReceiptStatus;
use Afree\Inventory\Domain\MovementType;
use Afree\Inventory\Domain\Quantity;
use Afree\Inventory\Infrastructure\Models\ExpectedReceipt;
use Illuminate\Database\ConnectionInterface;

/**
 * « Réceptionner » : la marchandise attendue entre en stock par un mouvement
 * d'entrée, une seule fois. La vérification des seuils suit le mouvement.
 */
final class ReceiveExpectedReceipt
{
    public const string SOURCE_TYPE = 'inventory.expected_receipt';

    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly RecordStockMovement $recordStockMovement,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $receiptId, ?string $userId): ExpectedReceipt
    {
        return $this->database->transaction(function () use ($receiptId, $userId): ExpectedReceipt {
            $receipt = ExpectedReceipt::query()->lockForUpdate()->findOrFail($receiptId);

            if ($receipt->status !== ExpectedReceiptStatus::Pending) {
                throw ExpectedReceiptClosed::because($receipt->status);
            }

            $movement = $this->recordStockMovement->handle(
                $receipt->product_id,
                $receipt->warehouse_id,
                MovementType::In,
                Quantity::of((string) $receipt->quantity)->format(),
                self::SOURCE_TYPE,
                $receipt->id,
                $userId,
            );

            $receipt->forceFill([
                'status' => ExpectedReceiptStatus::Received,
                'movement_id' => $movement->getKey(),
                'received_at' => now(),
                'received_by' => $userId,
            ])->save();

            $this->audit->record('inventory.expected_receipt.received', 'inventory_expected_receipts', $receipt->id, [
                'after' => ['status' => ExpectedReceiptStatus::Received->value, 'movement_id' => $receipt->movement_id],
            ]);

            return $receipt;
        });
    }
}
