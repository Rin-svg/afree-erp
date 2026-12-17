<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Numbering\DocumentNumberer;
use Afree\Base\Contracts\Numbering\SequenceDefinition;
use Afree\Base\Contracts\Numbering\SequenceReset;
use Afree\Billing\Contracts\Events\PaymentReceived;
use Afree\Billing\Contracts\Events\SupplierPaymentMade;
use Afree\Billing\Domain\BillingConflict;
use Afree\Billing\Domain\BillingInvalid;
use Afree\Billing\Infrastructure\BillingPayment;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

final class RecordInvoicePayment
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly InvoiceRecords $records,
        private readonly BillingAmounts $amounts,
        private readonly DocumentNumberer $numberer,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array{amount: string|int|float, method: string, received_on?: string|null, reference?: string|null} $data */
    public function __invoke(string $invoiceId, array $data): BillingPayment
    {
        return $this->database->transaction(function () use ($invoiceId, $data): BillingPayment {
            $invoice = $this->records->invoice($invoiceId, lock: true);

            if ($invoice->status !== 'validated') {
                throw BillingConflict::invoice($invoice->id, $invoice->status, 'pay');
            }

            $amount = $this->amounts->money($data['amount'], $invoice->currency);

            if (! $amount->isPositive()) {
                throw BillingInvalid::invalidAmount('le paiement doit être supérieur à zéro.');
            }

            $paid = Money::zero($invoice->currency);

            foreach ($this->records->payments($invoice, lock: true) as $existingPayment) {
                $paid = $paid->plus($existingPayment->money());
            }

            $remaining = $invoice->money()->minus($paid);

            if ($amount->compareTo($remaining) > 0) {
                throw BillingInvalid::paymentExceedsBalance($remaining->amount());
            }

            $receivedOn = isset($data['received_on']) && is_string($data['received_on'])
                ? Carbon::parse($data['received_on'])
                : Carbon::today();
            $number = $this->numberer->next(
                new SequenceDefinition('billing.payment', 'PM', SequenceReset::Yearly),
                $receivedOn,
            );

            /** @var BillingPayment $payment */
            $payment = BillingPayment::query()->create([
                'invoice_id' => $invoice->id,
                'number' => $number,
                'amount' => $amount->amount(),
                'currency' => $invoice->currency,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'received_on' => $receivedOn,
            ]);

            $remaining = $remaining->minus($amount);

            if ($remaining->isZero()) {
                $invoice->status = 'paid';
                $invoice->paid_at = Carbon::now();
                $invoice->save();
            }

            if ($invoice->source_type === 'customer') {
                $this->events->publish(new PaymentReceived(
                    $payment->id,
                    $invoice->id,
                    $invoice->counterparty_id,
                    $amount->amount(),
                    $invoice->currency,
                    $receivedOn->toDateString(),
                ));
            } else {
                $this->events->publish(new SupplierPaymentMade(
                    $payment->id,
                    $invoice->id,
                    $invoice->counterparty_id,
                    $amount->amount(),
                    $invoice->currency,
                    $receivedOn->toDateString(),
                ));
            }

            $this->audit->record('billing.payment.recorded', 'afreebilling_payment', $payment->id, [
                'after' => [
                    'invoice_id' => $invoice->id,
                    'amount' => $amount->amount(),
                    'currency' => $invoice->currency,
                    'invoice_status' => $invoice->status,
                ],
            ]);

            return $payment;
        });
    }
}
