<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Billing\Domain\BillingNotFound;
use Afree\Billing\Infrastructure\BillingInvoice;
use Afree\Billing\Infrastructure\BillingInvoiceLine;
use Afree\Billing\Infrastructure\BillingPayment;
use Illuminate\Database\Eloquent\Collection;

final class InvoiceRecords
{
    public function invoice(string $invoiceId, bool $lock = false): BillingInvoice
    {
        $query = BillingInvoice::query();

        if ($lock) {
            $query->lockForUpdate();
        }

        $invoice = $query->find($invoiceId);

        return $invoice ?? throw BillingNotFound::invoice($invoiceId);
    }

    /** @return Collection<int, BillingInvoiceLine> */
    public function lines(BillingInvoice $invoice): Collection
    {
        return BillingInvoiceLine::query()
            ->where('invoice_id', $invoice->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    /** @return Collection<int, BillingPayment> */
    public function payments(BillingInvoice $invoice, bool $lock = false): Collection
    {
        $query = BillingPayment::query()
            ->where('invoice_id', $invoice->id)
            ->orderBy('received_on')
            ->orderBy('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get();
    }
}
