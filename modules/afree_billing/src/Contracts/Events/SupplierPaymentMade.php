<?php

declare(strict_types=1);

namespace Afree\Billing\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/** A supplier payment was recorded against a validated invoice. */
final readonly class SupplierPaymentMade implements IntegrationEvent
{
    public function __construct(
        public string $paymentId,
        public string $invoiceId,
        public string $supplierId,
        public string $amount,
        public string $currency,
        public string $paidOn,
    ) {}

    public static function eventName(): string
    {
        return 'billing.supplier_payment_made';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'payment_id' => $this->paymentId,
            'invoice_id' => $this->invoiceId,
            'supplier_id' => $this->supplierId,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'paid_on' => $this->paidOn,
        ];
    }
}
