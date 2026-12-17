<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Billing\Contracts\Events\InvoiceGenerated;
use Afree\Billing\Contracts\Events\SupplierInvoiceValidated;
use Afree\Billing\Domain\BillingConflict;
use Afree\Billing\Domain\BillingInvalid;
use Afree\Billing\Infrastructure\BillingInvoice;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

final class ValidateInvoice
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly InvoiceRecords $records,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $invoiceId): BillingInvoice
    {
        return $this->database->transaction(function () use ($invoiceId): BillingInvoice {
            $invoice = $this->records->invoice($invoiceId, lock: true);

            if ($invoice->status !== 'draft') {
                throw BillingConflict::invoice($invoice->id, $invoice->status, 'validate');
            }

            if ($this->records->lines($invoice)->isEmpty()) {
                throw BillingInvalid::invoiceMissingLines();
            }

            $issuedOn = Carbon::today();
            $invoice->status = 'validated';
            $invoice->issued_on = $issuedOn;
            $invoice->validated_at = Carbon::now();
            $invoice->save();

            if ($invoice->source_type === 'customer') {
                $this->events->publish(new InvoiceGenerated(
                    $invoice->id,
                    $invoice->number,
                    $invoice->counterparty_id,
                    $invoice->counterparty_name,
                    $issuedOn->toDateString(),
                    $invoice->due_on->toDateString(),
                    (string) $invoice->total,
                    $invoice->currency,
                ));
            } else {
                $this->events->publish(new SupplierInvoiceValidated(
                    $invoice->id,
                    $invoice->number,
                    $invoice->counterparty_id,
                    $invoice->counterparty_name,
                    $issuedOn->toDateString(),
                    $invoice->due_on->toDateString(),
                    (string) $invoice->total,
                    $invoice->currency,
                ));
            }

            $this->audit->record('billing.invoice.validated', 'afreebilling_invoice', $invoice->id, [
                'after' => ['status' => $invoice->status, 'issued_on' => $issuedOn->toDateString()],
            ]);

            return $invoice;
        });
    }
}
