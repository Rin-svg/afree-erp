<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Opportunities, pipeline and activities API of afree_crm.
 */
final class CrmOpportunityApiTest extends TestCase
{
    use CrmTestHelpers;
    use CrmTestPermissions;
    use RefreshDatabase;

    private string $acme;

    private string $token;

    private string $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateCrm();
        $this->acme = $this->createOrganization('Acme');
        $this->token = $this->tokenFor($this->acme, self::CRM_ALL);
        $this->customer = $this->createPartner($this->acme);
    }

    public function test_an_opportunity_moves_through_the_pipeline_and_is_won(): void
    {
        $id = $this->createOpportunityViaApi(['amount' => '1000000.00', 'expected_close_date' => '2027-03-31']);

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/crm/opportunities/{$id}")
            ->assertOk()
            ->assertJsonPath('data.stage', 'prospecting')
            ->assertJsonPath('data.probability', 10)
            ->assertJsonPath('data.weighted_amount', '100000.00')
            ->assertJsonPath('data.expected_close_date', '2027-03-31');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/opportunities/{$id}/stage", ['stage' => 'proposal'])
            ->assertOk()
            ->assertJsonPath('data.stage', 'proposal')
            ->assertJsonPath('data.probability', 50)
            ->assertJsonPath('data.weighted_amount', '500000.00');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/opportunities/{$id}/stage", ['stage' => 'negotiation', 'probability' => 80])
            ->assertOk()
            ->assertJsonPath('data.probability', 80);

        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/crm/opportunities/{$id}", ['amount' => '1250000.50', 'title' => 'Parc informatique'])
            ->assertOk()
            ->assertJsonPath('data.amount', '1250000.50')
            ->assertJsonPath('data.weighted_amount', '1000000.40')
            ->assertJsonPath('data.title', 'Parc informatique');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/opportunities/{$id}/win")
            ->assertOk()
            ->assertJsonPath('data.stage', 'won')
            ->assertJsonPath('data.probability', 100);

        $this->assertSame(2, DB::table('base_outbox')->where('event_name', 'crm.opportunity_stage_changed')->count());
        $this->assertDatabaseHas('base_outbox', ['event_name' => 'crm.opportunity_won']);
        $payload = json_decode((string) DB::table('base_outbox')->where('event_name', 'crm.opportunity_won')->value('payload'), true);
        $this->assertSame(['opportunity_id' => $id, 'partner_id' => $this->customer, 'title' => 'Parc informatique', 'amount' => '1250000.50', 'currency' => 'XAF'], $payload);

        // A won opportunity is read-only.
        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/crm/opportunities/{$id}", ['title' => 'Autre'])->assertStatus(409);
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/opportunities/{$id}/stage", ['stage' => 'proposal'])->assertStatus(409);
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/opportunities/{$id}/lose", ['reason' => 'Trop tard'])->assertStatus(409);
    }

    public function test_business_rules_of_opportunities_are_enforced(): void
    {
        // Neither a lead nor a customer.
        $this->withToken($this->token)->postJson('/api/v1/crm/opportunities', ['title' => 'Orpheline'])->assertUnprocessable();

        // A supplier is not a customer.
        $supplier = $this->createPartner($this->acme, 'Fournisseur', customer: false);
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson('/api/v1/crm/opportunities', ['title' => 'Achat', 'partner_id' => $supplier])->assertUnprocessable();

        // Amounts: never negative, two decimals at most; closed stages are refused at creation.
        foreach ([['amount' => '-5'], ['amount' => '10.555'], ['stage' => 'won'], ['probability' => 101], ['currency' => 'EURO'], ['currency' => 'EUR']] as $invalid) {
            $this->forgetAuthentication();
            $this->withToken($this->token)->postJson('/api/v1/crm/opportunities', ['title' => 'Test', 'partner_id' => $this->customer, ...$invalid])
                ->assertUnprocessable();
        }

        // Losing needs a reason; winning an opportunity without customer is refused.
        $this->forgetAuthentication();
        $lead = (string) $this->withToken($this->token)->postJson('/api/v1/crm/leads', ['name' => 'Prospect'])->json('data.id');
        $this->forgetAuthentication();
        $id = (string) $this->withToken($this->token)->postJson('/api/v1/crm/opportunities', ['title' => 'Sans client', 'lead_id' => $lead])
            ->assertCreated()->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/opportunities/{$id}/win")->assertUnprocessable();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/opportunities/{$id}/lose", ['reason' => ''])->assertUnprocessable();

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/opportunities/{$id}/lose", ['reason' => 'Concurrent moins cher'])
            ->assertOk()
            ->assertJsonPath('data.stage', 'lost')
            ->assertJsonPath('data.probability', 0)
            ->assertJsonPath('data.lost_reason', 'Concurrent moins cher');

        $this->assertSame(1, DB::table('afreecrm_opportunity')->count());
    }

    public function test_the_pipeline_sums_amounts_per_stage_in_the_single_currency(): void
    {
        $this->createOpportunityViaApi(['amount' => '1000.00']);
        $this->createOpportunityViaApi(['amount' => '500.50']);
        $this->createOpportunityViaApi(['amount' => '200.00', 'currency' => 'xaf', 'stage' => 'proposal']);
        $won = $this->createOpportunityViaApi(['amount' => '300.00']);
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/opportunities/{$won}/win")->assertOk();

        $this->forgetAuthentication();
        $response = $this->withToken($this->token)->getJson('/api/v1/crm/pipeline')
            ->assertOk()
            ->assertJsonPath('data.open_count', 3);

        $stages = [];

        foreach ((array) $response->json('data.stages') as $stage) {
            $stages[$stage['stage']] = $stage;
        }

        $this->assertSame(['prospecting', 'qualification', 'proposal', 'negotiation', 'won', 'lost'], array_keys($stages));
        $this->assertSame(2, $stages['prospecting']['count']);
        $this->assertSame([['currency' => 'XAF', 'amount' => '1500.50', 'weighted_amount' => '150.05']], $stages['prospecting']['totals']);
        $this->assertSame([['currency' => 'XAF', 'amount' => '200.00', 'weighted_amount' => '100.00']], $stages['proposal']['totals']);
        $this->assertSame(1, $stages['won']['count']);
        $this->assertSame([], $stages['lost']['totals']);

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson('/api/v1/crm/opportunities?open=1')->assertOk()->assertJsonPath('meta.total', 3);
        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson('/api/v1/crm/opportunities?stage=won')->assertOk()->assertJsonPath('meta.total', 1);
        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/crm/opportunities?partner_id={$this->customer}")->assertOk()->assertJsonPath('meta.total', 4);
    }

    public function test_activities_are_added_completed_and_removed(): void
    {
        $id = $this->createOpportunityViaApi();

        $this->forgetAuthentication();
        $call = (string) $this->withToken($this->token)->postJson("/api/v1/crm/opportunities/{$id}/activities", [
            'type' => 'call',
            'subject' => 'Rappeler le directeur achats',
            'due_at' => '2020-01-01T09:00:00+01:00',
        ])->assertCreated()
            ->assertJsonPath('data.completed_at', null)
            ->assertJsonPath('data.is_overdue', true)
            ->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/opportunities/{$id}/activities", ['type' => 'note', 'subject' => 'Client intéressé'])
            ->assertCreated()
            ->assertJsonPath('data.is_overdue', false);

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/crm/opportunities/{$id}/activities")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $call);

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/activities/{$call}/complete")->assertOk()->assertJsonPath('data.is_overdue', false);
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/activities/{$call}/complete")->assertOk();
        $this->assertSame(1, DB::table('base_audit_log')->where('action', 'crm.activity.completed')->count());

        $this->forgetAuthentication();
        $this->withToken($this->token)->deleteJson("/api/v1/crm/activities/{$call}")->assertNoContent();
        $this->assertDatabaseMissing('afreecrm_activity', ['id' => $call]);
        $this->assertSame(1, DB::table('base_audit_log')->where('action', 'crm.activity.removed')->count());

        $reader = $this->tokenFor($this->acme, ['crm.activity.read']);
        $this->forgetAuthentication();
        $this->withToken($reader)->postJson("/api/v1/crm/opportunities/{$id}/activities", ['type' => 'call', 'subject' => 'Non'])->assertForbidden();
    }

    public function test_opportunities_of_another_organization_are_invisible(): void
    {
        $id = $this->createOpportunityViaApi();
        $globexToken = $this->tokenFor($this->createOrganization('Globex'), self::CRM_ALL);

        $this->forgetAuthentication();
        $this->withToken($globexToken)->getJson("/api/v1/crm/opportunities/{$id}")->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($globexToken)->postJson("/api/v1/crm/opportunities/{$id}/win")->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($globexToken)->postJson("/api/v1/crm/opportunities/{$id}/activities", ['type' => 'call', 'subject' => 'Espion'])->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($globexToken)->getJson('/api/v1/crm/pipeline')->assertOk()->assertJsonPath('data.open_count', 0);

        // A Globex user cannot attach an Acme customer either.
        $this->forgetAuthentication();
        $this->withToken($globexToken)->postJson('/api/v1/crm/opportunities', ['title' => 'Vol', 'partner_id' => $this->customer])->assertUnprocessable();
    }

    /** @param array<string, mixed> $overrides */
    private function createOpportunityViaApi(array $overrides = []): string
    {
        $this->forgetAuthentication();

        return (string) $this->withToken($this->token)->postJson('/api/v1/crm/opportunities', [
            'title' => 'Équipement informatique',
            'partner_id' => $this->customer,
            ...$overrides,
        ])->assertCreated()->json('data.id');
    }
}
