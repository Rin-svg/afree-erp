<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\Reporting\InteractsWithReporting;
use Tests\Fixtures\Reporting\SimulatedOrderValidated;
use Tests\Fixtures\Reporting\SimulatedStockMovementRecorded;
use Tests\TestCase;

/**
 * Module 10 (afree_reporting) : lecture des événements des autres modules.
 * DONNÉES FICTIVES : les événements sont simulés (tests/Fixtures/Reporting).
 */
final class ReportingIngestionTest extends TestCase
{
    use InteractsWithReporting;
    use RefreshDatabase;

    private string $acme;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateReporting();
        $this->acme = $this->createOrganization('Acme');
    }

    public function test_events_delivered_by_the_outbox_fill_the_fact_tables_of_their_organization(): void
    {
        $this->seedSampleData($this->acme);

        $this->assertSame(0, DB::table('base_outbox')->where('status', '!=', 'published')->count());
        $this->assertSame(5, DB::table('reporting_fact_sales')->where('organization_id', $this->acme)->count());
        $this->assertSame(2, DB::table('reporting_fact_invoices')->where('organization_id', $this->acme)->count());
        $this->assertSame(1, DB::table('reporting_fact_payments')->where('organization_id', $this->acme)->count());
        $this->assertSame(4, DB::table('reporting_fact_stock_movements')->where('organization_id', $this->acme)->count());
        $this->assertSame(3, DB::table('reporting_fact_employees')->where('organization_id', $this->acme)->count());

        $this->assertDatabaseHas('reporting_fact_sales', [
            'organization_id' => $this->acme,
            'order_number' => 'CMD-0001',
            'line_no' => 2,
            'product_name' => 'Article fictif 2',
            'currency' => 'XAF',
        ]);
    }

    public function test_a_redelivered_message_is_recorded_only_once(): void
    {
        $this->deliver($this->acme, $this->order('order-1'));
        $messageId = (string) DB::table('base_outbox')->value('id');

        DB::table('base_outbox')->where('id', $messageId)->update(['status' => 'pending', 'available_at' => now()]);
        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $this->assertSame(1, DB::table('reporting_fact_sales')->count());
    }

    public function test_facts_of_another_organization_stay_separate(): void
    {
        $globex = $this->createOrganization('Globex');

        $this->deliver($this->acme, $this->order('order-1'));
        $this->deliver($globex, $this->order('order-2'));

        $this->assertSame(1, DB::table('reporting_fact_sales')->where('organization_id', $this->acme)->count());
        $this->assertSame(1, DB::table('reporting_fact_sales')->where('organization_id', $globex)->count());
    }

    public function test_a_malformed_event_is_refused_and_kept_in_the_outbox(): void
    {
        $this->deliver($this->acme, new SimulatedStockMovementRecorded([
            'movement_id' => 'movement-x', 'product_id' => 'product-1', 'product_name' => 'Article fictif 1',
            'movement_type' => 'vol', 'quantity' => '3', 'occurred_at' => '2026-11-01',
        ]));

        $this->assertSame(0, DB::table('reporting_fact_stock_movements')->count());
        $this->assertNotSame('published', DB::table('base_outbox')->value('status'));
    }

    public function test_events_are_ignored_while_the_module_is_disabled(): void
    {
        $this->artisan('afree:modules:deactivate', ['module' => 'afree_reporting'])->assertSuccessful();

        $this->deliver($this->acme, $this->order('order-1'));

        $this->assertSame(0, DB::table('reporting_fact_sales')->count());
    }

    private function order(string $id): SimulatedOrderValidated
    {
        return new SimulatedOrderValidated([
            'order_id' => $id, 'order_number' => strtoupper($id), 'customer_name' => 'Client fictif',
            'currency' => 'XAF', 'validated_at' => '2026-11-05',
            'lines' => [['product_name' => 'Article fictif', 'quantity' => '1', 'total_excl_tax' => '1000']],
        ]);
    }
}
