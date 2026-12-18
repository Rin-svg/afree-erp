<?php

declare(strict_types=1);

namespace Afree\Billing\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/** A payment was recorded against a customer invoice. */
final readonly class PaymentReceived implements IntegrationEvent
{
    public function __construct(
        public string $paymentId,
        public string $invoiceId,
        public string $customerId,
        public string $amount,
        public string $currency,
        public string $receivedOn,
    ) {}

    public static function eventName(): string
    {
        return 'billing.payment_received';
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
            'customer_id' => $this->customerId,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'received_on' => $this->receivedOn,
        ];
    }
}
