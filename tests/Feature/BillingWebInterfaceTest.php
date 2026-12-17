<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Billing\Infrastructure\BillingOrder;
use Afree\Billing\Infrastructure\BillingOrderLine;
use Afree\Catalog\Contracts\Testing\CatalogFakes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Billing web screens (afree_billing): supplier and product selection lists
 * built from the real contracts, permissions, lifecycle actions and
 * organization isolation.
 */
final class BillingWebInterfaceTest extends TestCase
{
    use BillingTestHelpers;
    use RefreshDatabase;

    private string $acme;

    private string $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateBilling();
        $this->acme = $this->createOrganization('Acme');
        $this->supplier = $this->createSupplier($this->acme);
    }

    public function test_screens_require_permissions_and_the_dashboard_links_to_billing(): void
    {
        $nobody = $this->userIn($this->acme, []);
        $reader = $this->userIn($this->acme, ['billing.order.read']);

        $this->actingAs($nobody)->get(route('billing.index'))->assertForbidden();
        $this->actingAs($reader)->get(route('billing.index'))->assertOk()->assertSee('css/billing.css');
        $this->actingAs($reader)->get(route('billing.orders.create'))->assertForbidden();
        $this->actingAs($reader)->get(route('dashboard'))->assertOk()->assertSee('/billing', false);
    }

    public function test_the_supplier_and_product_lists_come_from_the_linked_modules(): void
    {
        $this->createSupplier($this->acme, 'Archivé SARL', status: 'archived');
        $this->createSupplier($this->acme, 'Client SARL', supplier: false, customer: true);
        $this->createSupplier($this->createOrganization('Globex'), 'Étranger SARL');

        $this->actingAs($this->userIn($this->acme, self::BILLING_ALL));

        $this->get(route('billing.orders.create'))
            ->assertOk()
            ->assertSee('Grossiste Mvondo')
            ->assertSee('Sélectionnez un fournisseur')
            ->assertDontSee('Archivé SARL')
            ->assertDontSee('Client SARL')
            ->assertDontSee('Étranger SARL');

        $this->post(route('billing.orders.store'), ['supplier_id' => $this->supplier])->assertRedirect();
        $order = BillingOrder::query()->firstOrFail();

        $this->get(route('billing.orders.show', ['order' => $order->id]))
            ->assertOk()
            ->assertSee('Grossiste Mvondo')
            ->assertSee('RIZ-25 — Riz 25 kg')
            ->assertSee('SRV-LIVRAISON — Livraison')
            ->assertDontSee('OLD-01 — Ancien produit')
            ->assertDontSee(__('billing::ui.lines.no_products'));
    }

    public function test_an_order_is_managed_from_the_web_screens(): void
    {
        $this->actingAs($this->userIn($this->acme, self::BILLING_ALL));

        $this->get(route('billing.orders.create'))->assertOk()->assertSee('XAF');

        $this->post(route('billing.orders.store'), [
            'supplier_id' => $this->supplier,
            'expected_date' => '2027-01-15',
            'notes' => 'Livraison au marché central',
            'currency' => 'XAF',
        ])->assertSessionHas('status', __('billing::ui.messages.order_created'));

        $order = BillingOrder::query()->firstOrFail();

        $this->get(route('billing.orders.show', ['order' => $order->id]))
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee('Grossiste Mvondo')
            ->assertSee(__('billing::ui.lines.empty'));

        $this->post(route('billing.orders.lines.store', ['order' => $order->id]), [
            'product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID,
            'quantity' => '2.000',
        ])->assertSessionHas('status', __('billing::ui.messages.line_added'));

        $this->get(route('billing.orders.show', ['order' => $order->id]))
            ->assertOk()
            ->assertSee('RIZ-25')
            ->assertSee('44,00')
            ->assertSee(__('billing::ui.orders.show.submit_submit'));

        $this->patch(route('billing.orders.update', ['order' => $order->id]), [
            'supplier_id' => $this->supplier,
            'expected_date' => '2027-02-01',
            'notes' => 'Livraison confirmée',
        ])->assertSessionHas('status', __('billing::ui.messages.order_updated'));

        $this->post(route('billing.orders.submit', ['order' => $order->id]))
            ->assertSessionHas('status', __('billing::ui.messages.order_submitted'));
        $this->get(route('billing.orders.show', ['order' => $order->id]))
            ->assertOk()
            ->assertSee(__('billing::ui.orders.show.approve_submit'));

        // A submitted order is no longer editable from the interface.
        $this->get(route('billing.orders.edit', ['order' => $order->id]))
            ->assertRedirect(route('billing.orders.show', ['order' => $order->id]));

        $this->post(route('billing.orders.approve', ['order' => $order->id]))
            ->assertSessionHas('status', __('billing::ui.messages.order_approved'));
        $this->get(route('billing.orders.show', ['order' => $order->id]))
            ->assertOk()
            ->assertSee(__('billing::ui.receipts.receive_submit'));

        $line = BillingOrderLine::query()->where('order_id', $order->id)->firstOrFail();

        $this->post(route('billing.orders.receipts.store', ['order' => $order->id]), [
            'lines' => [['order_line_id' => $line->id, 'quantity' => '1.000']],
            'note' => 'Première livraison',
        ])->assertSessionHas('status', __('billing::ui.messages.receipt_recorded'));

        $this->get(route('billing.orders.show', ['order' => $order->id]))
            ->assertOk()
            ->assertSee('Première livraison')
            ->assertSee(__('billing::ui.receipts.receive_submit'))
            ->assertDontSee(__('billing::ui.orders.show.cancel_submit'));

        $this->post(route('billing.orders.receipts.store', ['order' => $order->id]), [
            'lines' => [['order_line_id' => $line->id, 'quantity' => '1.000']],
        ])->assertSessionHas('status', __('billing::ui.messages.receipt_recorded'));

        $this->get(route('billing.orders.show', ['order' => $order->id]))
            ->assertOk()
            ->assertSee(__('billing::ui.orders.show.close_submit'));

        $this->post(route('billing.orders.close', ['order' => $order->id]))
            ->assertSessionHas('status', __('billing::ui.messages.order_closed'));

        $this->get(route('billing.index'))
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee(__('billing::ui.status.closed'));

        $this->assertDatabaseHas('afreebilling_order', ['id' => $order->id, 'status' => 'closed']);
    }

    public function test_a_rejected_order_shows_its_reason_and_is_read_only(): void
    {
        $this->actingAs($this->userIn($this->acme, self::BILLING_ALL));

        $this->post(route('billing.orders.store'), ['supplier_id' => $this->supplier])->assertRedirect();
        $order = BillingOrder::query()->firstOrFail();

        $this->post(route('billing.orders.lines.store', ['order' => $order->id]), [
            'product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID,
            'quantity' => '1.000',
        ])->assertSessionHas('status');
        $this->post(route('billing.orders.submit', ['order' => $order->id]))->assertSessionHas('status');
        $this->post(route('billing.orders.reject', ['order' => $order->id]), ['reason' => 'Fournisseur indisponible'])
            ->assertSessionHas('status', __('billing::ui.messages.order_rejected'));

        $this->get(route('billing.orders.show', ['order' => $order->id]))
            ->assertOk()
            ->assertSee('Fournisseur indisponible')
            ->assertDontSee(__('billing::ui.orders.show.approve_submit'));

        $this->get(route('billing.orders.edit', ['order' => $order->id]))
            ->assertRedirect(route('billing.orders.show', ['order' => $order->id]));
    }

    public function test_organizations_do_not_see_each_others_orders(): void
    {
        $this->actingAs($this->userIn($this->acme, self::BILLING_ALL));
        $this->post(route('billing.orders.store'), ['supplier_id' => $this->supplier])->assertRedirect();
        $order = BillingOrder::query()->firstOrFail();

        $otherUser = $this->userIn($this->createOrganization('Globex'), self::BILLING_ALL);
        $this->actingAs($otherUser)->get(route('billing.orders.show', ['order' => $order->id]))->assertNotFound();
        $this->actingAs($otherUser)->get(route('billing.index'))->assertOk()->assertDontSee($order->number);
    }
}
