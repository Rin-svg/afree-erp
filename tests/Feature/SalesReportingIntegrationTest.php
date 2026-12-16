<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Reporting\ReportingServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * End-to-end link between afree_sales and afree_reporting: validating an
 * order through the API feeds the real reporting fact table through the
 * transactional outbox and the relay, without simulated events.
 */
final class SalesReportingIntegrationTest extends TestCase
{
    use RefreshDatabase;
    use SalesTestHelpers;

    private string $acme;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateSales();
        $this->artisan('afree:modules:activate', ['module' => 'afree_reporting'])->assertSuccessful();
        $this->app->register(ReportingServiceProvider::class);

        $this->acme = $this->createOrganization('Acme');
        $this->token = $this->tokenFor($this->acme, self::SALES_ALL);
    }

    public function test_a_validated_sales_order_feeds_the_reporting_sales_facts(): void
    {
        $customer = $this->createCustomer($this->acme);
        $orderId = $this->createOrderViaApi($this->token, $customer);

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/validate")->assertOk();

        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $facts = DB::table('reporting_fact_sales')->where('organization_id', $this->acme)->orderBy('line_no')->get();
        $this->assertCount(2, $facts);

        $first = $facts[0];
        $this->assertSame('CMD-2026-00001', $first->order_number);
        $this->assertSame('Boulangerie Mvondo', $first->customer_name);
        $this->assertSame('Riz 25 kg', $first->product_name);
        $this->assertSame('10.000', bcadd((string) $first->quantity, '0', 3));
        $this->assertSame('300.00', bcadd((string) $first->amount_excl_tax, '0', 2));
        $this->assertSame('XAF', $first->currency);

        $second = $facts[1];
        $this->assertSame('Livraison', $second->product_name);
        $this->assertSame('5.00', bcadd((string) $second->amount_excl_tax, '0', 2));

        // The reporting listener ran once and the outbox is fully published.
        $this->assertSame(0, DB::table('base_outbox')->where('organization_id', $this->acme)->where('status', '!=', 'published')->count());
    }
}
