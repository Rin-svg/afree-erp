<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Catalog\Contracts\Testing\CatalogFakes;
use Afree\Purchase\Infrastructure\PurchaseOrder;
use Afree\Purchase\Infrastructure\PurchaseOrderLine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Purchase web screens (afree_purchase): order list, creation, lines,
 * submission, approval, rejection, cancellation and goods receipts.
 */
final class PurchaseWebInterfaceTest extends TestCase
{
    use PurchaseTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activatePurchase();
    }

    public function test_purchase_screens_require_permissions_and_the_menu_links_to_the_module(): void
    {
        $organization = $this->createOrganization();
        $nobody = $this->userIn($organization, []);
        $reader = $this->userIn($organization, ['purchase.order.read']);

        $this->actingAs($nobody)->get(route('purchase.index'))->assertForbidden();
        $this->actingAs($nobody)->get(route('dashboard'))->assertOk()->assertDontSee('/purchase', false);

        $this->actingAs($reader)->get(route('purchase.index'))
            ->assertOk()
            ->assertSee(__('purchase::ui.orders.index.heading'))
            ->assertSee(__('purchase::ui.orders.index.empty'));
        $this->actingAs($reader)->get(route('dashboard'))->assertOk()->assertSee('/purchase', false);
        $this->actingAs($reader)->get(route('purchase.orders.create'))->assertForbidden();
    }

    public function test_a_purchase_order_is_created_approved_and_received_from_the_web_interface(): void
    {
        $organization = $this->createOrganization();
        $supplier = $this->createSupplier($organization, 'Grossiste Ndiaye SARL');
        $this->actingAs($this->userIn($organization, self::PURCHASE_ALL));

        $this->get(route('purchase.orders.create'))->assertOk()->assertSee('XAF');

        $this->post(route('purchase.orders.store'), [
            'supplier_id' => $supplier,
            'expected_date' => '2027-02-15',
            'notes' => 'Commande trimestrielle',
            'currency' => 'XAF',
        ])->assertSessionHas('status', __('purchase::ui.messages.order_created'));

        $order = PurchaseOrder::query()->where('supplier_id', $supplier)->firstOrFail();
        $this->assertSame('draft', $order->status);

        $this->get(route('purchase.index', ['q' => $order->number]))
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee('Grossiste Ndiaye SARL');

        $this->get(route('purchase.orders.show', ['order' => $order->id]))
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee('Grossiste Ndiaye SARL')
            ->assertSee(__('purchase::ui.lines.empty'));

        $this->get(route('purchase.orders.edit', ['order' => $order->id]))->assertOk()->assertSee('Commande trimestrielle');

        $this->patch(route('purchase.orders.update', ['order' => $order->id]), [
            'supplier_id' => $supplier,
            'notes' => 'Commande trimestrielle mise à jour',
        ])->assertSessionHas('status', __('purchase::ui.messages.order_updated'));
        $this->assertDatabaseHas('afreepurchase_order', ['id' => $order->id, 'notes' => 'Commande trimestrielle mise à jour']);

        $this->post(route('purchase.orders.lines.store', ['order' => $order->id]), [
            'product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID,
            'quantity' => '10',
            'unit_price' => '25.00',
        ])->assertSessionHas('status', __('purchase::ui.messages.line_added'));

        $line = PurchaseOrderLine::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertSame('RIZ-25', $line->sku);
        $this->assertSame('250.00', (string) $order->fresh()?->total);

        $this->get(route('purchase.orders.show', ['order' => $order->id]))
            ->assertOk()
            ->assertSee('RIZ-25')
            ->assertSee('Riz 25 kg')
            ->assertSee(__('purchase::ui.orders.show.submit_submit'));

        $this->patch(route('purchase.orders.lines.update', ['order' => $order->id, 'line' => $line->id]), [
            'quantity' => '20',
            'unit_price' => '25.00',
        ])->assertSessionHas('status', __('purchase::ui.messages.line_updated'));
        $this->assertDatabaseHas('afreepurchase_order', ['id' => $order->id, 'total' => '500.00']);

        $this->post(route('purchase.orders.submit', ['order' => $order->id]))
            ->assertSessionHas('status', __('purchase::ui.messages.order_submitted'));
        $this->assertDatabaseHas('afreepurchase_order', ['id' => $order->id, 'status' => 'submitted']);

        $this->get(route('purchase.orders.show', ['order' => $order->id]))
            ->assertOk()
            ->assertSee(__('purchase::ui.orders.show.approve_submit'))
            ->assertSee(__('purchase::ui.orders.show.read_only'));
        $this->get(route('purchase.orders.edit', ['order' => $order->id]))
            ->assertRedirect(route('purchase.orders.show', ['order' => $order->id]));

        $this->post(route('purchase.orders.approve', ['order' => $order->id]))
            ->assertSessionHas('status', __('purchase::ui.messages.order_approved'));
        $this->get(route('purchase.orders.show', ['order' => $order->id]))
            ->assertOk()
            ->assertSee(__('purchase::ui.receipts.receive_title'));

        $this->post(route('purchase.orders.receipts.store', ['order' => $order->id]), [
            'note' => 'Livraison complète',
            'lines' => [['order_line_id' => $line->id, 'quantity' => '20']],
        ])->assertSessionHas('status', __('purchase::ui.messages.receipt_recorded'));
        $this->assertDatabaseHas('afreepurchase_order', ['id' => $order->id, 'status' => 'received']);

        $this->get(route('purchase.orders.show', ['order' => $order->id]))
            ->assertOk()
            ->assertSee(__('purchase::ui.receipts.section'))
            ->assertSee('Livraison complète')
            ->assertSee(__('purchase::ui.orders.show.close_submit'));

        $this->post(route('purchase.orders.close', ['order' => $order->id]))
            ->assertSessionHas('status', __('purchase::ui.messages.order_closed'));
        $this->assertDatabaseHas('afreepurchase_order', ['id' => $order->id, 'status' => 'closed']);
    }

    public function test_rejection_cancellation_and_validation_errors_are_reported_on_web_forms(): void
    {
        $organization = $this->createOrganization();
        $supplier = $this->createSupplier($organization);
        $this->actingAs($this->userIn($organization, self::PURCHASE_ALL));

        $this->from(route('purchase.orders.create'))->post(route('purchase.orders.store'), ['supplier_id' => ''])
            ->assertRedirect(route('purchase.orders.create'))
            ->assertSessionHasErrors('supplier_id');
        $this->assertSame(0, PurchaseOrder::query()->count());

        $this->post(route('purchase.orders.store'), ['supplier_id' => $supplier]);
        $order = PurchaseOrder::query()->firstOrFail();

        // An unknown product is reported on the order screen.
        $this->from(route('purchase.orders.show', ['order' => $order->id]))
            ->post(route('purchase.orders.lines.store', ['order' => $order->id]), [
                'product_id' => '01900000-0000-7000-8000-000000000399',
                'quantity' => '1',
            ])->assertSessionHasErrors('purchase');
        $this->assertSame(0, PurchaseOrderLine::query()->count());

        // Submitting without a line is refused.
        $this->from(route('purchase.orders.show', ['order' => $order->id]))
            ->post(route('purchase.orders.submit', ['order' => $order->id]))
            ->assertSessionHasErrors('purchase');
        $this->assertDatabaseHas('afreepurchase_order', ['id' => $order->id, 'status' => 'draft']);

        $this->post(route('purchase.orders.lines.store', ['order' => $order->id]), [
            'product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID,
            'quantity' => '3',
            'unit_price' => '20.00',
        ])->assertSessionHas('status', __('purchase::ui.messages.line_added'));
        $this->post(route('purchase.orders.submit', ['order' => $order->id]));

        // Rejecting needs a reason.
        $this->from(route('purchase.orders.show', ['order' => $order->id]))
            ->post(route('purchase.orders.reject', ['order' => $order->id]), ['reason' => ''])
            ->assertSessionHasErrors('reason');
        $this->post(route('purchase.orders.reject', ['order' => $order->id]), ['reason' => 'Trop cher'])
            ->assertSessionHas('status', __('purchase::ui.messages.order_rejected'));
        $this->assertDatabaseHas('afreepurchase_order', ['id' => $order->id, 'status' => 'rejected', 'rejection_reason' => 'Trop cher']);

        // Another order is cancelled from the web screen.
        $this->post(route('purchase.orders.store'), ['supplier_id' => $supplier]);
        $toCancel = PurchaseOrder::query()->where('id', '!=', $order->id)->firstOrFail();
        $this->post(route('purchase.orders.cancel', ['order' => $toCancel->id]), ['reason' => 'Erreur de saisie'])
            ->assertSessionHas('status', __('purchase::ui.messages.order_cancelled'));
        $this->assertDatabaseHas('afreepurchase_order', ['id' => $toCancel->id, 'status' => 'cancelled', 'cancel_reason' => 'Erreur de saisie']);
    }

    public function test_records_of_another_organization_are_invisible_and_immutable(): void
    {
        $acme = $this->createOrganization();
        $supplier = $this->createSupplier($acme);
        $this->actingAs($this->userIn($acme, self::PURCHASE_ALL));

        $this->post(route('purchase.orders.store'), ['supplier_id' => $supplier, 'notes' => 'Commande Acme']);
        $order = PurchaseOrder::query()->firstOrFail();
        $this->post(route('purchase.orders.lines.store', ['order' => $order->id]), [
            'product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID,
            'quantity' => '4',
            'unit_price' => '20.00',
        ]);
        $line = PurchaseOrderLine::query()->where('order_id', $order->id)->firstOrFail();

        $this->actingAs($this->userIn($this->createOrganization(), self::PURCHASE_ALL));

        $this->get(route('purchase.orders.show', ['order' => $order->id]))->assertNotFound();
        $this->get(route('purchase.orders.edit', ['order' => $order->id]))->assertNotFound();
        $this->patch(route('purchase.orders.update', ['order' => $order->id]), ['supplier_id' => $supplier, 'notes' => 'Piratage'])->assertNotFound();
        $this->post(route('purchase.orders.submit', ['order' => $order->id]))->assertNotFound();
        $this->post(route('purchase.orders.lines.store', ['order' => $order->id]), [
            'product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID,
            'quantity' => '1',
        ])->assertNotFound();
        $this->post(route('purchase.orders.receipts.store', ['order' => $order->id]), [
            'lines' => [['order_line_id' => $line->id, 'quantity' => '1']],
        ])->assertNotFound();
        $this->get(route('purchase.index'))->assertOk()->assertDontSee($order->number);

        $this->assertDatabaseHas('afreepurchase_order', ['id' => $order->id, 'notes' => 'Commande Acme', 'status' => 'draft']);
        $this->assertSame(1, PurchaseOrderLine::query()->withoutGlobalScopes()->count());
    }
}
