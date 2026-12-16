<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Ingestion;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Reporting\Infrastructure\FactInvoice;
use Afree\Reporting\Infrastructure\FactPayment;
use Illuminate\Support\Carbon;

/** Factures émises, paiements reçus et factures en retard. */
final class BillingFacts
{
    public function recordInvoiceGenerated(EventEnvelope $event): void
    {
        $invoice = PayloadReader::of($event);

        FactInvoice::query()->create([
            'message_id' => $event->messageId,
            'invoice_id' => $invoice->string('invoice_id'),
            'invoice_number' => $invoice->string('invoice_number'),
            'customer_id' => $invoice->optionalString('customer_id'),
            'customer_name' => $invoice->string('customer_name'),
            'issued_on' => $invoice->date('issued_on'),
            'due_on' => $invoice->date('due_on'),
            'total_incl_tax' => $invoice->decimal('total_incl_tax'),
            'currency' => $invoice->currency(),
            'is_overdue' => false,
            'recorded_at' => Carbon::now(),
        ]);
    }

    public function recordPaymentReceived(EventEnvelope $event): void
    {
        $payment = PayloadReader::of($event);

        FactPayment::query()->create([
            'message_id' => $event->messageId,
            'payment_id' => $payment->string('payment_id'),
            'invoice_id' => $payment->optionalString('invoice_id'),
            'customer_id' => $payment->optionalString('customer_id'),
            'amount' => $payment->decimal('amount'),
            'currency' => $payment->currency(),
            'received_on' => $payment->date('received_on'),
            'recorded_at' => Carbon::now(),
        ]);
    }

    /**
     * Marque la facture en retard. Si la facture n'est pas encore connue du reporting,
     * rien n'est modifié : la règle de notification est quand même évaluée.
     */
    public function markInvoiceOverdue(EventEnvelope $event): void
    {
        $invoiceId = PayloadReader::of($event)->string('invoice_id');

        FactInvoice::query()->where('invoice_id', $invoiceId)->update(['is_overdue' => true]);
    }
}
