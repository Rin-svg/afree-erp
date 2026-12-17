<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Numbering\DocumentNumberer;
use Afree\Base\Contracts\Numbering\SequenceDefinition;
use Afree\Base\Contracts\Numbering\SequenceReset;
use Afree\Billing\Domain\BillingConflict;
use Afree\Billing\Domain\BillingInvalid;
use Afree\Billing\Infrastructure\BillingInvoice;
use Afree\Billing\Infrastructure\BillingInvoiceLine;
use Afree\Billing\Infrastructure\BillingInvoiceSource;
use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Sales\Contracts\SalesOrderDirectory;
use Afree\Sales\Contracts\SalesOrderLineSummary;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Creates a draft invoice from validated sales or received supplier quantities.
 */
final class CreateInvoice
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly BillingRecords $records,
        private readonly BillingAmounts $amounts,
        private readonly SalesOrderDirectory $salesOrders,
        private readonly PartnerDirectory $partners,
        private readonly DocumentNumberer $numberer,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * @param  array{source_type: string, source_order_id: string, due_on: string, quantity_basis?: string, notes?: string|null}  $data
     *
     * @throws BillingConflict
     * @throws BillingInvalid
     */
    public function __invoke(array $data): BillingInvoice
    {
        return $this->database->transaction(function () use ($data): BillingInvoice {
            $type = $data['source_type'];
            $sourceId = $data['source_order_id'];
            $basis = $type === 'customer'
                ? (string) ($data['quantity_basis'] ?? $this->amounts->defaultInvoiceQuantityBasis())
                : 'received';

            BillingInvoiceSource::query()->firstOrCreate([
                'source_type' => $type,
                'source_order_id' => $sourceId,
            ]);
            BillingInvoiceSource::query()
                ->where('source_type', $type)
                ->where('source_order_id', $sourceId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($type === 'supplier') {
                return $this->createSupplierInvoice($sourceId, $basis, $data);
            }

            if ($type === 'customer') {
                return $this->createCustomerInvoice($sourceId, $basis, $data);
            }

            throw BillingInvalid::invoiceSourceUnavailable($sourceId);
        });
    }

    /** @param array<string, mixed> $data */
    private function createSupplierInvoice(string $orderId, string $basis, array $data): BillingInvoice
    {
        $order = $this->records->order($orderId, lock: true);

        if (! in_array($order->status, ['approved', 'received', 'closed'], true)) {
            throw BillingConflict::order($order->id, $order->status, 'invoice');
        }

        $supplier = $this->partners->lookup($order->supplier_id);

        if ($supplier === null || ! $supplier->isSupplier || $supplier->status !== 'active') {
            throw BillingInvalid::unknownSupplier($order->supplier_id);
        }

        $lines = [];

        foreach ($this->records->lines($order) as $line) {
            $quantity = bcsub(
                (string) $line->received_quantity,
                $this->alreadyInvoicedQuantity('supplier', $orderId, $line->id),
                3,
            );

            if (bccomp($quantity, '0', 3) > 0) {
                $lines[] = [
                    'source_line_id' => $line->id,
                    'product_id' => $line->product_id,
                    'description' => $line->name,
                    'quantity' => $quantity,
                    'unit_price' => (string) $line->unit_price,
                    'tax_rate' => '0',
                ];
            }
        }

        if ($lines === []) {
            throw BillingInvalid::invoiceSourceUnavailable($orderId);
        }

        return $this->persist(
            'supplier',
            $orderId,
            $order->supplier_id,
            $supplier->name,
            $order->currency,
            'received',
            $lines,
            $data,
        );
    }

    /** @param array<string, mixed> $data */
    private function createCustomerInvoice(string $orderId, string $basis, array $data): BillingInvoice
    {
        $order = $this->salesOrders->lookup($orderId);

        if ($order === null || ! $order->isConfirmed()) {
            throw BillingInvalid::invoiceSourceUnavailable($orderId);
        }

        if (! in_array($basis, ['delivered', 'ordered'], true)) {
            throw BillingInvalid::invalidAmount('la base de facturation doit être « delivered » ou « ordered ».');
        }

        $lines = [];

        foreach ($order->lines as $line) {
            $availableQuantity = $basis === 'delivered' ? $line->quantityDelivered : $line->quantityOrdered;
            $quantity = bcsub(
                $availableQuantity,
                $this->alreadyInvoicedQuantity('customer', $orderId, $line->id),
                3,
            );

            if (bccomp($quantity, '0', 3) > 0) {
                $lines[] = $this->salesLine($line, $quantity);
            }
        }

        if ($lines === []) {
            throw BillingInvalid::invoiceSourceUnavailable($orderId);
        }

        return $this->persist(
            'customer',
            $orderId,
            $order->customerId,
            $order->customerName,
            $order->total->currency(),
            $basis,
            $lines,
            $data,
        );
    }

    /** @return array{source_line_id: string, product_id: string|null, description: string, quantity: string, unit_price: string, tax_rate: string} */
    private function salesLine(SalesOrderLineSummary $line, string $quantity): array
    {
        return [
            'source_line_id' => $line->id,
            'product_id' => $line->productId,
            'description' => $line->description,
            'quantity' => $quantity,
            'unit_price' => $line->unitPrice,
            'tax_rate' => $line->taxRate,
        ];
    }

    private function alreadyInvoicedQuantity(string $type, string $orderId, string $lineId): string
    {
        $quantity = BillingInvoiceLine::query()
            ->where('source_line_id', $lineId)
            ->whereIn('invoice_id', BillingInvoice::query()
                ->where('source_type', $type)
                ->where('source_order_id', $orderId)
                ->select('id'))
            ->sum('quantity');

        return bcadd((string) $quantity, '0', 3);
    }

    /**
     * @param  list<array{source_line_id: string, product_id: string|null, description: string, quantity: string, unit_price: string, tax_rate: string}>  $lines
     * @param  array<string, mixed>  $data
     */
    private function persist(
        string $type,
        string $sourceId,
        string $counterpartyId,
        string $counterpartyName,
        string $currency,
        string $basis,
        array $lines,
        array $data,
    ): BillingInvoice {
        $subtotal = Money::zero($currency);
        $taxTotal = Money::zero($currency);
        $priced = [];

        foreach ($lines as $line) {
            $lineSubtotal = Money::of($line['unit_price'], $currency)->multipliedBy($line['quantity']);
            $lineTax = $lineSubtotal->multipliedBy(bcdiv($line['tax_rate'], '100', 8));
            $subtotal = $subtotal->plus($lineSubtotal);
            $taxTotal = $taxTotal->plus($lineTax);
            $priced[] = [...$line, 'subtotal' => $lineSubtotal->amount(), 'tax_total' => $lineTax->amount(), 'total' => $lineSubtotal->plus($lineTax)->amount()];
        }

        $issuedOn = Carbon::today();
        $prefix = $type === 'customer' ? 'FC' : 'FF';
        $sequence = $type === 'customer' ? 'billing.customer_invoice' : 'billing.supplier_invoice';
        $number = $this->numberer->next(new SequenceDefinition($sequence, $prefix, SequenceReset::Yearly), $issuedOn);

        /** @var BillingInvoice $invoice */
        $invoice = BillingInvoice::query()->create([
            'number' => $number,
            'source_type' => $type,
            'source_order_id' => $sourceId,
            'counterparty_id' => $counterpartyId,
            'counterparty_name' => $counterpartyName,
            'status' => 'draft',
            'quantity_basis' => $basis,
            'currency' => $currency,
            'subtotal' => $subtotal->amount(),
            'tax_total' => $taxTotal->amount(),
            'total' => $subtotal->plus($taxTotal)->amount(),
            'due_on' => $data['due_on'],
            'notes' => $data['notes'] ?? null,
        ]);

        foreach ($priced as $line) {
            BillingInvoiceLine::query()->create([
                'invoice_id' => $invoice->id,
                ...$line,
            ]);
        }

        $this->audit->record('billing.invoice.created', 'afreebilling_invoice', $invoice->id, [
            'after' => [
                'number' => $invoice->number,
                'source_type' => $type,
                'source_order_id' => $sourceId,
                'total' => $invoice->total,
                'currency' => $currency,
            ],
        ]);

        return $invoice;
    }
}
