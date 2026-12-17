<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Catalog\CatalogServiceProvider;
use Afree\Sales\Infrastructure\Quote;
use Afree\Sales\SalesServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * End-to-end link between afree_crm and afree_sales: winning an opportunity
 * prepares a draft quote through the transactional outbox and the relay,
 * without simulated events.
 */
final class CrmSalesIntegrationTest extends TestCase
{
    use CrmTestHelpers;
    use CrmTestPermissions;
    use RefreshDatabase;

    private string $acme;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateCrm();
        $this->artisan('afree:modules:activate', ['module' => 'afree_catalog'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_sales'])->assertSuccessful();
        $this->app->register(CatalogServiceProvider::class);
        $this->app->register(SalesServiceProvider::class);

        $this->acme = $this->createOrganization('Acme');
        $this->token = $this->tokenFor($this->acme, [...self::CRM_ALL, 'sales.quote.read']);
    }

    public function test_a_won_opportunity_prepares_one_draft_quote_for_its_customer(): void
    {
        $customer = $this->createPartner($this->acme, 'SOCIETE BMS');
        $opportunity = $this->winOpportunity($customer, 'Matériel informatique', '4500000');

        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $quote = Quote::query()->withoutGlobalScopes()->where('crm_opportunity_id', $opportunity)->sole();
        $this->assertSame($this->acme, $quote->organization_id);
        $this->assertSame($customer, $quote->customer_id);
        $this->assertSame('SOCIETE BMS', $quote->customer_name);
        $this->assertSame('draft', $quote->status);
        $this->assertSame('XAF', $quote->currency);
        $this->assertStringContainsString('Matériel informatique', (string) $quote->notes);
        $this->assertStringContainsString('4500000.00 XAF', (string) $quote->notes);
        $this->assertSame('published', DB::table('base_outbox')->where('event_name', 'crm.opportunity_won')->value('status'));
        $this->assertSame(1, DB::table('base_outbox')->where('event_name', 'sales.quote_created')->count());

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/sales/quotes/{$quote->id}")
            ->assertOk()
            ->assertJsonPath('data.crm_opportunity_id', $opportunity);

        $this->actingAs($this->userIn($this->acme, ['sales.quote.read', 'crm.opportunity.read']))
            ->get(route('sales.quotes.show', ['quote' => $quote->id]))
            ->assertOk()
            ->assertSee(__('sales::ui.quotes.show.crm_opportunity_link'))
            ->assertSee(route('crm.opportunities.show', ['opportunity' => $opportunity]), false);

        // A redelivered event never creates a second quote.
        DB::table('base_outbox')->where('event_name', 'crm.opportunity_won')->update(['status' => 'pending', 'published_at' => null]);
        $this->artisan('afree:outbox:relay')->assertSuccessful();
        $this->assertSame(1, Quote::query()->withoutGlobalScopes()->where('crm_opportunity_id', $opportunity)->count());
    }

    public function test_no_quote_is_prepared_when_the_customer_was_archived_in_the_meantime(): void
    {
        $customer = $this->createPartner($this->acme);
        $opportunity = $this->winOpportunity($customer, 'Contrat', '1000');
        DB::table('afreepartners_partner')->where('id', $customer)->update(['status' => 'archived']);

        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $this->assertSame(0, Quote::query()->withoutGlobalScopes()->where('crm_opportunity_id', $opportunity)->count());
        $this->assertSame('published', DB::table('base_outbox')->where('event_name', 'crm.opportunity_won')->value('status'));
    }

    private function winOpportunity(string $customer, string $title, string $amount): string
    {
        $this->forgetAuthentication();
        $id = (string) $this->withToken($this->token)->postJson('/api/v1/crm/opportunities', [
            'title' => $title, 'partner_id' => $customer, 'amount' => $amount,
        ])->assertCreated()->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/opportunities/{$id}/win")->assertOk();

        return $id;
    }
}
