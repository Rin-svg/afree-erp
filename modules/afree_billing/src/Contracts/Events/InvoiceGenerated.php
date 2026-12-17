<?php

declare(strict_types=1);

namespace Afree\Billing\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/** Customer invoice validated and ready for reporting. */
final readonly class InvoiceGenerated implements IntegrationEvent
{
    public function __construct(
        public string $invoiceId,
        public string $invoiceNumber,
        public string $customerId,
        public string $customerName,
        public string $issuedOn,
        public string $dueOn,
        public string $total,
        public string $currency,
    ) {}

    public static function eventName(): string
    {
        return 'billing.invoice_generated';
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
            'customer_id' => $this->customerId,
            'customer_name' => $this->customerName,
            'issued_on' => $this->issuedOn,
            'due_on' => $this->dueOn,
            'total_incl_tax' => $this->total,
            'currency' => $this->currency,
        ];
    }
}
