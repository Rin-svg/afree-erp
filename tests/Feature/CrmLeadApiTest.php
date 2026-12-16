<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Leads API of afree_crm: creation, update, listing, conversion into a
 * customer of afree_partners and disqualification.
 */
final class CrmLeadApiTest extends TestCase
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
        $this->acme = $this->createOrganization('Acme');
        $this->token = $this->tokenFor($this->acme, self::CRM_ALL);
    }

    public function test_a_lead_can_be_created_read_updated_and_listed(): void
    {
        $id = $this->createLeadViaApi();

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/crm/leads/{$id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Awa Mbarga')
            ->assertJsonPath('data.status', 'new')
            ->assertJsonPath('data.source', 'referral');

        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/crm/leads/{$id}", ['status' => 'qualified', 'phone' => '+237 690 00 00 00'])
            ->assertOk()
            ->assertJsonPath('data.status', 'qualified')
            ->assertJsonPath('data.phone', '+237 690 00 00 00');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson('/api/v1/crm/leads', ['name' => 'Jean Kamga', 'source' => 'website'])->assertCreated();

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson('/api/v1/crm/leads?q=MBAR')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $id)
            ->assertJsonPath('meta.total', 1);

        // LIKE wildcards typed by the user are searched literally.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson('/api/v1/crm/leads', ['name' => 'Remise 100% fidélité', 'company_name' => 'Promo_2027'])->assertCreated();
        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson('/api/v1/crm/leads?q='.urlencode('100%'))
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson('/api/v1/crm/leads?q='.urlencode('o_2'))
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson('/api/v1/crm/leads?q='.urlencode('%'))
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson('/api/v1/crm/leads?source=website')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Jean Kamga');

        $this->assertDatabaseHas('base_outbox', ['event_name' => 'crm.lead_created', 'event_version' => 1, 'organization_id' => $this->acme]);
        $this->assertSame(1, DB::table('base_audit_log')->where('action', 'crm.lead.updated')->count());
    }

    public function test_a_lead_name_is_required_and_cannot_be_emptied(): void
    {
        $this->withToken($this->token)->postJson('/api/v1/crm/leads', ['name' => '   '])->assertUnprocessable();
        $this->assertSame(0, DB::table('afreecrm_lead')->count());

        $id = $this->createLeadViaApi();
        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/crm/leads/{$id}", ['name' => ''])->assertUnprocessable();
        $this->assertDatabaseHas('afreecrm_lead', ['id' => $id, 'name' => 'Awa Mbarga']);
    }

    public function test_a_lead_is_converted_into_an_existing_customer_with_a_new_opportunity(): void
    {
        $id = $this->createLeadViaApi();
        $partner = $this->createPartner($this->acme);

        $this->forgetAuthentication();
        $response = $this->withToken($this->token)->postJson("/api/v1/crm/leads/{$id}/convert", [
            'partner_id' => $partner,
            'opportunity' => ['title' => 'Équipement du siège', 'amount' => '2500000.00'],
        ])->assertOk()
            ->assertJsonPath('data.lead.status', 'converted')
            ->assertJsonPath('data.lead.partner_id', $partner)
            ->assertJsonPath('data.opportunity.partner_id', $partner)
            ->assertJsonPath('data.opportunity.lead_id', $id)
            ->assertJsonPath('data.opportunity.amount', '2500000.00')
            ->assertJsonPath('data.opportunity.currency', 'XAF')
            ->assertJsonPath('data.opportunity.stage', 'prospecting');

        $this->assertNotNull($response->json('data.lead.converted_at'));
        $this->assertDatabaseHas('base_outbox', ['event_name' => 'crm.lead_converted']);
        $this->assertDatabaseHas('base_outbox', ['event_name' => 'crm.opportunity_created']);

        // A converted lead is read-only.
        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/crm/leads/{$id}", ['name' => 'Autre'])->assertStatus(409);
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/leads/{$id}/convert", ['partner_id' => $partner])->assertStatus(409);
    }

    public function test_conversion_requires_an_active_customer_of_the_same_organization(): void
    {
        $id = $this->createLeadViaApi();
        $supplier = $this->createPartner($this->acme, 'Fournisseur SA', customer: false);
        $archived = $this->createPartner($this->acme, 'Ancien client', status: 'archived');
        $foreign = $this->createPartner($this->createOrganization('Globex'), 'Client Globex');

        foreach ([$supplier, $archived, $foreign, (string) Str::uuid()] as $partner) {
            $this->forgetAuthentication();
            $this->withToken($this->token)->postJson("/api/v1/crm/leads/{$id}/convert", ['partner_id' => $partner])
                ->assertUnprocessable();
        }

        $this->assertDatabaseHas('afreecrm_lead', ['id' => $id, 'status' => 'new', 'partner_id' => null]);
        $this->assertSame(0, DB::table('base_outbox')->where('event_name', 'crm.lead_converted')->count());
    }

    public function test_disqualifying_a_lead_needs_a_reason_and_loses_its_open_opportunities(): void
    {
        $id = $this->createLeadViaApi();

        $this->forgetAuthentication();
        $opportunity = (string) $this->withToken($this->token)->postJson('/api/v1/crm/opportunities', [
            'title' => 'Affaire du prospect',
            'lead_id' => $id,
        ])->assertCreated()->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/leads/{$id}/disqualify", ['reason' => ' '])->assertUnprocessable();

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/leads/{$id}/disqualify", ['reason' => 'Budget inexistant'])
            ->assertOk()
            ->assertJsonPath('data.status', 'disqualified')
            ->assertJsonPath('data.disqualified_reason', 'Budget inexistant');

        $this->assertDatabaseHas('afreecrm_opportunity', ['id' => $opportunity, 'stage' => 'lost', 'probability' => 0, 'lost_reason' => 'Budget inexistant']);
        $this->assertDatabaseHas('base_outbox', ['event_name' => 'crm.lead_disqualified']);

        // A disqualified lead cannot receive a new opportunity.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson('/api/v1/crm/opportunities', ['title' => 'Nouvelle', 'lead_id' => $id])
            ->assertUnprocessable();
    }

    public function test_leads_of_another_organization_are_invisible(): void
    {
        $id = $this->createLeadViaApi();
        $globexToken = $this->tokenFor($this->createOrganization('Globex'), self::CRM_ALL);

        $this->forgetAuthentication();
        $this->withToken($globexToken)->getJson("/api/v1/crm/leads/{$id}")->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($globexToken)->patchJson("/api/v1/crm/leads/{$id}", ['name' => 'Piratage'])->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($globexToken)->getJson('/api/v1/crm/leads')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_requests_without_token_or_permission_are_refused(): void
    {
        $this->postJson('/api/v1/crm/leads', ['name' => 'Sans jeton'])->assertUnauthorized();

        $reader = $this->tokenFor($this->acme, ['crm.lead.read']);
        $this->forgetAuthentication();
        $this->withToken($reader)->postJson('/api/v1/crm/leads', ['name' => 'Lecteur'])->assertForbidden();
        $this->forgetAuthentication();
        $this->withToken($reader)->getJson('/api/v1/crm/leads')->assertOk();

        $this->assertSame(0, DB::table('afreecrm_lead')->count());
    }

    private function createLeadViaApi(): string
    {
        $this->forgetAuthentication();

        return (string) $this->withToken($this->token)->postJson('/api/v1/crm/leads', [
            'name' => 'Awa Mbarga',
            'company_name' => 'Mbarga Distribution',
            'email' => 'awa@mbarga.example',
            'source' => 'referral',
        ])->assertCreated()->json('data.id');
    }
}
