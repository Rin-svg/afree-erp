<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Catalog\Contracts\Testing\CatalogFakes;
use Afree\Sales\Infrastructure\Delivery;
use Afree\Sales\Infrastructure\Quote;
use Afree\Sales\Infrastructure\SalesOrder;
use Afree\Sales\Infrastructure\SalesOrderLine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sales web screens (afree_sales): overview, quotes, orders, lines and
 * deliveries, with permissions, lifecycle actions and organization isolation.
 */
final class SalesWebInterfaceTest extends TestCase
{
    use RefreshDatabase;
    use SalesTestHelpers;

    private string $acme;

    private string $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateSales();
        $this->acme = $this->createOrganization('Acme');
        $this->customer = $this->createCustomer($this->acme);
    }

    public function test_sales_screens_require_permissions_and_the_menu_links_to_the_module(): void
    {
        $nobody = $this->userIn($this->acme, []);
        $reader = $this->userIn($this->acme, ['sales.quote.read']);

        $this->actingAs($nobody)->get(route('sales.web.index'))->assertForbidden();
        $this->actingAs($nobody)->get(route('sales.quotes.index'))->assertForbidden();
        $this->actingAs($nobody)->get(route('sales.orders.index'))->assertForbidden();
        $this->actingAs($nobody)->get(route('dashboard'))->assertOk()->assertDontSee('/sales', false);

        $this->actingAs($reader)->get(route('sales.web.index'))
            ->assertOk()
            ->assertSee(__('sales::ui.overview.heading'))
            ->assertSee('css/sales.css');
        $this->actingAs($reader)->get(route('sales.quotes.index'))
            ->assertOk()
            ->assertSee(__('sales::ui.quotes.index.empty'));
        $this->actingAs($reader)->get(route('sales.orders.index'))->assertForbidden();
        $this->actingAs($reader)->get(route('sales.quotes.create'))->assertForbidden();
        $this->actingAs($reader)->get(route('dashboard'))->assertOk()->assertSee('/sales', false);
    }

    public function test_a_quote_is_managed_and_converted_into_a_delivered_order_from_the_web_interface(): void
    {
        $this->actingAs($this->userIn($this->acme, self::SALES_ALL));

        $this->get(route('sales.quotes.create'))->assertOk()->assertSee('XAF');

        $this->post(route('sales.quotes.store'), [
            'customer_id' => $this->customer,
            'valid_until' => '2027-01-15',
            'notes' => 'Livraison au marché central',
        ])->assertSessionHas('status', __('sales::ui.messages.quote_created'));

        $quote = Quote::query()->firstOrFail();

        $this->get(route('sales.quotes.show', ['quote' => $quote->id]))
            ->assertOk()
            ->assertSee($quote->number)
            ->assertSee('Boulangerie Mvondo')
            ->assertSee(__('sales::ui.quote_lines.empty'));

        $this->post(route('sales.quotes.lines.store', ['quote' => $quote->id]), [
            'product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID,
            'quantity' => '2.000',
        ])->assertSessionHas('status', __('sales::ui.messages.quote_line_added'));

        $this->get(route('sales.quotes.show', ['quote' => $quote->id]))
            ->assertOk()
            ->assertSee('RIZ-25')
            ->assertSee(__('sales::ui.quotes.show.send_submit'));

        $this->patch(route('sales.quotes.update', ['quote' => $quote->id]), [
            'customer_id' => $this->customer,
            'valid_until' => '2027-02-01',
            'notes' => 'Livraison confirmée',
        ])->assertSessionHas('status', __('sales::ui.messages.quote_updated'));

        $this->post(route('sales.quotes.send', ['quote' => $quote->id]))
            ->assertSessionHas('status', __('sales::ui.messages.quote_sent'));
        $this->get(route('sales.quotes.show', ['quote' => $quote->id]))
            ->assertOk()
            ->assertSee(__('sales::ui.quotes.show.accept_submit'));

        $this->post(route('sales.quotes.accept', ['quote' => $quote->id]))
            ->assertSessionHas('status', __('sales::ui.messages.quote_accepted'));
        $this->get(route('sales.quotes.show', ['quote' => $quote->id]))
            ->assertOk()
            ->assertSee(__('sales::ui.quotes.show.convert_submit'));

        $response = $this->post(route('sales.quotes.convert', ['quote' => $quote->id]), [
            'warehouse_id' => '01900000-0000-7000-8000-000000000401',
            'expected_delivery_date' => '2027-01-20',
        ]);

        $order = SalesOrder::query()->firstOrFail();
        $response->assertRedirect(route('sales.orders.show', ['order' => $order->id]));
        $this->assertDatabaseHas('afreesales_quote', ['id' => $quote->id, 'status' => 'accepted', 'converted_order_id' => $order->id]);

        $this->get(route('sales.orders.show', ['order' => $order->id]))
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee('RIZ-25')
            ->assertSee(__('sales::ui.orders.show.validate_submit'));

        $this->post(route('sales.orders.validate', ['order' => $order->id]))
            ->assertSessionHas('status', __('sales::ui.messages.order_validated'));

        $line = SalesOrderLine::query()->where('order_id', $order->id)->firstOrFail();

        $this->get(route('sales.orders.show', ['order' => $order->id]))
            ->assertOk()
            ->assertSee(__('sales::ui.orders.show.delivery_submit'));

        $this->post(route('sales.orders.deliveries.store', ['order' => $order->id]), [
            'lines' => [
                ['order_line_id' => $line->id, 'quantity' => '2.000'],
            ],
            'note' => 'Livraison complète',
        ])->assertSessionHas('status', __('sales::ui.messages.delivery_recorded'));

        $this->assertDatabaseHas('afreesales_order', ['id' => $order->id, 'status' => 'delivered']);
        $delivery = Delivery::query()->firstOrFail();

        $this->get(route('sales.deliveries.show', ['delivery' => $delivery->id]))
            ->assertOk()
            ->assertSee($delivery->number)
            ->assertSee('RIZ-25')
            ->assertSee('Livraison complète');
    }

    public function test_an_order_is_created_with_its_lines_and_business_errors_are_reported(): void
    {
        $this->actingAs($this->userIn($this->acme, self::SALES_ALL));

        $this->from(route('sales.orders.create'))
            ->post(route('sales.orders.store'), ['customer_id' => ''])
            ->assertRedirect(route('sales.orders.create'))
            ->assertSessionHasErrors('customer_id');

        $this->post(route('sales.orders.store'), [
            'customer_id' => $this->customer,
            'currency' => 'XAF',
        ])->assertSessionHas('status', __('sales::ui.messages.order_created'));

        $order = SalesOrder::query()->firstOrFail();

        $this->get(route('sales.orders.show', ['order' => $order->id]))
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee(__('sales::ui.order_lines.empty'));

        $this->post(route('sales.orders.lines.store', ['order' => $order->id]), [
            'product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID,
            'quantity' => '3.000',
        ])->assertSessionHas('status', __('sales::ui.messages.order_line_added'));

        $this->from(route('sales.orders.show', ['order' => $order->id]))
            ->post(route('sales.orders.validate', ['order' => $order->id]))
            ->assertRedirect(route('sales.orders.show', ['order' => $order->id]))
            ->assertSessionHasErrors('sales');

        $line = SalesOrderLine::query()->where('order_id', $order->id)->firstOrFail();

        $this->patch(route('sales.orders.lines.update', ['order' => $order->id, 'line' => $line->id]), [
            'quantity' => '4.000',
            'unit_price' => '30.00',
            'warehouse_id' => '01900000-0000-7000-8000-000000000401',
        ])->assertSessionHas('status', __('sales::ui.messages.order_line_updated'));

        $this->post(route('sales.orders.validate', ['order' => $order->id]))
            ->assertSessionHas('status', __('sales::ui.messages.order_validated'));
        $this->assertDatabaseHas('afreesales_order', ['id' => $order->id, 'status' => 'validated']);

        $this->get(route('sales.orders.edit', ['order' => $order->id]))
            ->assertRedirect(route('sales.orders.show', ['order' => $order->id]))
            ->assertSessionHasErrors('sales');
    }

    public function test_records_of_another_organization_are_invisible(): void
    {
        $this->actingAs($this->userIn($this->acme, self::SALES_ALL));
        $this->post(route('sales.quotes.store'), ['customer_id' => $this->customer])->assertSessionHas('status');
        $quote = Quote::query()->firstOrFail();

        $this->post(route('sales.orders.store'), ['customer_id' => $this->customer])->assertSessionHas('status');
        $order = SalesOrder::query()->firstOrFail();

        $this->actingAs($this->userIn($this->createOrganization('Autre'), self::SALES_ALL));

        $this->get(route('sales.quotes.show', ['quote' => $quote->id]))->assertNotFound();
        $this->get(route('sales.quotes.edit', ['quote' => $quote->id]))->assertNotFound();
        $this->get(route('sales.orders.show', ['order' => $order->id]))->assertNotFound();
        $this->get(route('sales.quotes.index'))->assertOk()->assertDontSee($quote->number);
        $this->get(route('sales.orders.index'))->assertOk()->assertDontSee($order->number);
    }
}
