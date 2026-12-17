<?php

declare(strict_types=1);

namespace Afree\Inventory\Application\Receipts;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Inventory\Domain\ExpectedReceiptClosed;
use Afree\Inventory\Domain\ExpectedReceiptStatus;
use Afree\Inventory\Infrastructure\Models\ExpectedReceipt;
use Illuminate\Database\ConnectionInterface;

/** Annule une réception attendue : elle ne compte plus dans le prévisionnel. */
final class CancelExpectedReceipt
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $receiptId): ExpectedReceipt
    {
        return $this->database->transaction(function () use ($receiptId): ExpectedReceipt {
            $receipt = ExpectedReceipt::query()->lockForUpdate()->findOrFail($receiptId);

            if ($receipt->status !== ExpectedReceiptStatus::Pending) {
                throw ExpectedReceiptClosed::because($receipt->status);
            }

            $receipt->forceFill(['status' => ExpectedReceiptStatus::Cancelled])->save();

            $this->audit->record('inventory.expected_receipt.cancelled', 'inventory_expected_receipts', $receipt->id, [
                'after' => ['status' => ExpectedReceiptStatus::Cancelled->value],
            ]);

            return $receipt;
        });
    }
}
