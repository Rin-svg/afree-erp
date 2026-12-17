<?php

declare(strict_types=1);

namespace Afree\Billing\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/** Supplier invoice validated and ready for payment. */
final readonly class SupplierInvoiceValidated implements IntegrationEvent
{
    public function __construct(
        public string $invoiceId,
        public string $invoiceNumber,
        public string $supplierId,
        public string $supplierName,
        public string $issuedOn,
        public string $dueOn,
        public string $total,
        public string $currency,
    ) {}

    public static function eventName(): string
    {
        return 'billing.supplier_invoice_validated';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'invoice_id' => $this->invoiceId,
            'invoice_number' => $this->invoiceNumber,
            'supplier_id' => $this->supplierId,
            'supplier_name' => $this->supplierName,
            'issued_on' => $this->issuedOn,
            'due_on' => $this->dueOn,
            'total' => $this->total,
            'currency' => $this->currency,
        ];
    }
}
