<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Contracts\Testing\EventPublisherFake;
use Afree\Billing\BillingServiceProvider;
use Afree\Billing\Contracts\Events\InvoiceGenerated;
use Afree\Billing\Contracts\Events\PaymentReceived;
use Afree\Billing\Contracts\Events\SupplierInvoiceValidated;
use Afree\Billing\Contracts\Events\SupplierPaymentMade;
use Afree\Billing\Infrastructure\BillingInvoice;
use Afree\Billing\Infrastructure\BillingOrder;
use Afree\Billing\Infrastructure\BillingOrderLine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BillingInvoiceWorkflowTest extends TestCase
{
    use RefreshDatabase;
    use SalesTestHelpers;

    private string $organization;

    private string $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateSales();
        $this->artisan('afree:modules:activate', ['module' => 'afree_billing'])->assertSuccessful();
        $this->app->register(BillingServiceProvider::class);
        $this->organization = $this->createOrganization();
        $this->customer = $this->createCustomer($this->organization);
    }

    public function test_customer_invoice_can_be_validated_and_paid_in_installments(): void
    {
        $permissions = [
            ...self::SALES_ALL,
            'billing.invoice.read',
            'billing.invoice.create',
            'billing.invoice.validate',
            'billing.payment.create',
        ];
        $user = $this->userIn($this->organization, $permissions);
        $token = $user->createToken('billing-workflow', $permissions)->plainTextToken;
        $orderId = $this->createOrderViaApi($token, $this->customer);

        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/sales/orders/{$orderId}/validate")->assertOk();

        $events = EventPublisherFake::install($this->app);

        $this->actingAs($user)->post(route('billing.invoices.store'), [
            'source_type' => 'customer',
            'source_order_id' => $orderId,
            'quantity_basis' => 'ordered',
            'due_on' => '2027-01-15',
        ])->assertRedirect();

        $invoice = $this->firstInvoice();
        $this->assertSame('draft', $invoice->status);
        $this->assertDatabaseHas('afreebilling_invoice_line', [
            'invoice_id' => $invoice->id,
            'quantity' => '10.000',
        ]);
        $this->get(route('billing.invoices.show', ['invoice' => $invoice->id]))
            ->assertOk()
            ->assertSee(__('billing::ui.invoices.validate_submit'));
        $this->post(route('billing.invoices.store'), [
            'source_type' => 'customer',
            'source_order_id' => $orderId,
            'quantity_basis' => 'ordered',
            'due_on' => '2027-01-15',
        ])->assertSessionHasErrors('billing');
        $this->assertDatabaseCount('afreebilling_invoice', 1);

        $this->post(route('billing.invoices.validate', ['invoice' => $invoice->id]))
            ->assertSessionHas('status', __('billing::ui.messages.invoice_validated'));
        $events->assertPublished(InvoiceGenerated::class, static fn (InvoiceGenerated $event): bool => $event->invoiceId === $invoice->id);

        $firstPayment = Money::of('1.00', $invoice->currency);
        $balance = $invoice->money()->minus($firstPayment);

        $this->post(route('billing.invoices.payments.store', ['invoice' => $invoice->id]), [
            'amount' => $firstPayment->amount(),
            'method' => 'cash',
            'received_on' => '2026-12-17',
        ])->assertSessionHas('status', __('billing::ui.messages.payment_recorded'));

        $invoice = $this->refreshInvoice($invoice);
        $this->assertSame('validated', $invoice->status);

        $this->post(route('billing.invoices.payments.store', ['invoice' => $invoice->id]), [
            'amount' => $balance->plus(Money::of('0.01', $invoice->currency))->amount(),
            'method' => 'bank_transfer',
            'received_on' => '2026-12-17',
        ])->assertSessionHasErrors('billing');

        $this->post(route('billing.invoices.payments.store', ['invoice' => $invoice->id]), [
            'amount' => $balance->amount(),
            'method' => 'bank_transfer',
            'received_on' => '2026-12-17',
        ])->assertSessionHas('status', __('billing::ui.messages.payment_recorded'));

        $invoice = $this->refreshInvoice($invoice);
        $this->assertSame('paid', $invoice->status);
        $this->assertDatabaseCount('afreebilling_payment', 2);
        $events->assertPublished(PaymentReceived::class, times: 2);
    }

    public function test_customer_invoice_cannot_use_delivered_quantities_before_a_delivery(): void
    {
        $permissions = [...self::SALES_ALL, 'billing.invoice.create'];
        $user = $this->userIn($this->organization, $permissions);
        $token = $user->createToken('billing-workflow', $permissions)->plainTextToken;
        $orderId = $this->createOrderViaApi($token, $this->customer);

        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/sales/orders/{$orderId}/validate")->assertOk();

        $this->actingAs($user)->post(route('billing.invoices.store'), [
            'source_type' => 'customer',
            'source_order_id' => $orderId,
            'quantity_basis' => 'delivered',
            'due_on' => '2027-01-15',
        ])->assertSessionHasErrors('billing');

        $this->assertDatabaseCount('afreebilling_invoice', 0);
    }

    public function test_supplier_invoice_follows_full_receipt_and_is_paid_through_a_linked_payment(): void
    {
        $supplierId = $this->createCustomer($this->organization, 'Fournisseur test', customer: false);
        $orderId = '';
        $this->app->make(OrganizationContext::class)->runAs($this->organization, function () use ($supplierId, &$orderId): void {
            /** @var BillingOrder $order */
            $order = BillingOrder::query()->create([
                'number' => 'BC-2026-00001',
                'supplier_id' => $supplierId,
                'status' => 'received',
                'currency' => 'XAF',
                'total' => '20.00',
            ]);
            $orderId = $order->id;

            BillingOrderLine::query()->create([
                'order_id' => $order->id,
                'product_id' => '01900000-0000-7000-8000-000000000301',
                'sku' => 'TEST-1',
                'name' => 'Article test',
                'unit_price' => '10.00',
                'quantity' => '2.000',
                'received_quantity' => '2.000',
                'line_total' => '20.00',
            ]);
        });

        $user = $this->userIn($this->organization, [
            'billing.invoice.read',
            'billing.invoice.create',
            'billing.invoice.validate',
            'billing.payment.create',
        ]);
        $this->actingAs($user)->post(route('billing.invoices.store'), [
            'source_type' => 'supplier',
            'source_order_id' => $orderId,
            'due_on' => '2027-01-15',
        ])->assertRedirect();

        $invoice = $this->firstInvoice();
        $this->assertSame('supplier', $invoice->source_type);
        $this->assertSame('received', $invoice->quantity_basis);
        $this->assertDatabaseHas('afreebilling_invoice_line', [
            'invoice_id' => $invoice->id,
            'quantity' => '2.000',
        ]);

        $events = EventPublisherFake::install($this->app);
        $this->post(route('billing.invoices.validate', ['invoice' => $invoice->id]))
            ->assertSessionHas('status', __('billing::ui.messages.invoice_validated'));
        $events->assertPublished(SupplierInvoiceValidated::class);

        $this->post(route('billing.invoices.payments.store', ['invoice' => $invoice->id]), [
            'amount' => '20.00',
            'method' => 'bank_transfer',
            'received_on' => '2026-12-17',
        ])->assertSessionHas('status', __('billing::ui.messages.payment_recorded'));

        $invoice = $this->refreshInvoice($invoice);
        $this->assertSame('paid', $invoice->status);
        $this->assertDatabaseHas('afreebilling_payment', ['invoice_id' => $invoice->id, 'amount' => '20.00']);
        $events->assertPublished(SupplierPaymentMade::class);
    }

    private function firstInvoice(): BillingInvoice
    {
        return $this->app->make(OrganizationContext::class)->runAs(
            $this->organization,
            static fn (): BillingInvoice => BillingInvoice::query()->firstOrFail(),
        );
    }

    private function refreshInvoice(BillingInvoice $invoice): BillingInvoice
    {
        return $this->app->make(OrganizationContext::class)->runAs(
            $this->organization,
            static fn (): BillingInvoice => $invoice->refresh(),
        );
    }
}
