<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Crm\Infrastructure\Activity;
use Afree\Crm\Infrastructure\Lead;
use Afree\Crm\Infrastructure\Opportunity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CRM web screens (afree_crm): pipeline board, leads, opportunities and
 * activities.
 */
final class CrmWebInterfaceTest extends TestCase
{
    use CrmTestHelpers;
    use CrmTestPermissions;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateCrm();
    }

    public function test_crm_screens_require_permissions_and_the_menu_links_to_the_module(): void
    {
        $organization = $this->createOrganization();
        $nobody = $this->userIn($organization, []);
        $reader = $this->userIn($organization, ['crm.opportunity.read', 'crm.lead.read']);

        $this->actingAs($nobody)->get(route('crm.index'))->assertForbidden();
        $this->actingAs($nobody)->get(route('crm.leads.index'))->assertForbidden();
        $this->actingAs($nobody)->get(route('dashboard'))->assertOk()->assertDontSee('/crm', false);

        $this->actingAs($reader)->get(route('crm.index'))
            ->assertOk()
            ->assertSee(__('crm::ui.pipeline.heading'))
            ->assertSee(__('crm::ui.stage.prospecting'))
            ->assertSee(__('crm::ui.pipeline.column_empty'));
        $this->actingAs($reader)->get(route('crm.leads.index'))->assertOk()->assertSee(__('crm::ui.leads.index.empty'));
        $this->actingAs($reader)->get(route('crm.opportunities.index'))->assertOk()->assertSee(__('crm::ui.opportunities.index.empty'));
        $this->actingAs($reader)->get(route('dashboard'))->assertOk()->assertSee('/crm', false);
        $this->actingAs($reader)->get(route('crm.leads.create'))->assertForbidden();
        $this->actingAs($reader)->get(route('crm.opportunities.create'))->assertForbidden();
    }

    public function test_a_lead_is_created_qualified_and_converted_from_the_web_interface(): void
    {
        $organization = $this->createOrganization();
        $customer = $this->createPartner($organization, 'Mbarga Distribution SARL');
        $this->actingAs($this->userIn($organization, self::CRM_ALL));

        $this->post(route('crm.leads.store'), [
            'name' => 'Awa Mbarga',
            'company_name' => 'Mbarga Distribution',
            'email' => 'awa@mbarga.example',
            'source' => 'event',
        ])->assertSessionHas('status', __('crm::ui.messages.lead_created'));

        $lead = Lead::query()->where('name', 'Awa Mbarga')->firstOrFail();

        $this->get(route('crm.leads.index', ['q' => 'mbarga']))->assertOk()->assertSee('Awa Mbarga');
        $this->get(route('crm.leads.show', ['lead' => $lead->id]))
            ->assertOk()
            ->assertSee('awa@mbarga.example')
            ->assertSee(__('crm::ui.leads.show.convert_title'));
        $this->get(route('crm.leads.edit', ['lead' => $lead->id]))->assertOk()->assertSee('Mbarga Distribution');

        $this->patch(route('crm.leads.update', ['lead' => $lead->id]), [
            'name' => 'Awa Mbarga',
            'status' => 'qualified',
            'source' => 'event',
        ])->assertSessionHas('status', __('crm::ui.messages.lead_updated'));
        $this->assertDatabaseHas('afreecrm_lead', ['id' => $lead->id, 'status' => 'qualified']);

        $this->post(route('crm.leads.activities.store', ['lead' => $lead->id]), [
            'type' => 'meeting',
            'subject' => 'Démonstration au salon',
        ])->assertSessionHas('status', __('crm::ui.messages.activity_added'));

        $response = $this->post(route('crm.leads.convert', ['lead' => $lead->id]), [
            'partner_id' => $customer,
            'create_opportunity' => '1',
            'opportunity_title' => 'Équipement des points de vente',
            'opportunity_amount' => '4500000',
        ]);

        $opportunity = Opportunity::query()->where('title', 'Équipement des points de vente')->firstOrFail();
        $response->assertRedirect(route('crm.opportunities.show', ['opportunity' => $opportunity->id]));
        $this->assertSame($customer, $opportunity->partner_id);
        $this->assertDatabaseHas('afreecrm_lead', ['id' => $lead->id, 'status' => 'converted', 'partner_id' => $customer]);

        $this->get(route('crm.leads.show', ['lead' => $lead->id]))
            ->assertOk()
            ->assertSee('Mbarga Distribution SARL')
            ->assertSee('Démonstration au salon')
            ->assertSee(__('crm::ui.leads.show.closed_notice'))
            ->assertDontSee(__('crm::ui.leads.show.convert_submit'));
        $this->get(route('crm.leads.edit', ['lead' => $lead->id]))->assertRedirect(route('crm.leads.show', ['lead' => $lead->id]));
    }

    public function test_an_opportunity_is_managed_from_the_pipeline_to_the_win(): void
    {
        $organization = $this->createOrganization();
        $customer = $this->createPartner($organization, 'Hôtel du Plateau');
        $this->actingAs($this->userIn($organization, self::CRM_ALL));

        $this->get(route('crm.opportunities.create'))->assertOk()->assertSee('XAF');

        $this->post(route('crm.opportunities.store'), [
            'title' => 'Rénovation du hall',
            'partner_id' => $customer,
            'stage' => 'qualification',
            'amount' => '1200000.00',
            'currency' => 'XAF',
            'expected_close_date' => '2027-02-15',
        ])->assertSessionHas('status', __('crm::ui.messages.opportunity_created'));

        $opportunity = Opportunity::query()->where('title', 'Rénovation du hall')->firstOrFail();
        $this->assertSame(25, $opportunity->probability);

        $this->get(route('crm.index'))
            ->assertOk()
            ->assertSee('Rénovation du hall')
            ->assertSee('Hôtel du Plateau')
            ->assertSee("1\u{202F}200\u{202F}000,00 XAF");

        $this->from(route('crm.opportunities.show', ['opportunity' => $opportunity->id]))
            ->post(route('crm.opportunities.stage', ['opportunity' => $opportunity->id]), ['stage' => 'proposal'])
            ->assertRedirect(route('crm.opportunities.show', ['opportunity' => $opportunity->id]));
        $this->assertDatabaseHas('afreecrm_opportunity', ['id' => $opportunity->id, 'stage' => 'proposal', 'probability' => 50]);

        $this->patch(route('crm.opportunities.update', ['opportunity' => $opportunity->id]), [
            'title' => 'Rénovation du hall et du bar',
            'partner_id' => $customer,
            'amount' => '1500000',
            'currency' => 'XAF',
            'probability' => '60',
        ])->assertSessionHas('status', __('crm::ui.messages.opportunity_updated'));

        $this->post(route('crm.opportunities.activities.store', ['opportunity' => $opportunity->id]), [
            'type' => 'task',
            'subject' => 'Envoyer le devis',
            'due_at' => '2027-01-10 10:00',
        ])->assertSessionHas('status', __('crm::ui.messages.activity_added'));
        $activity = Activity::query()->where('subject', 'Envoyer le devis')->firstOrFail();
        $this->post(route('crm.activities.complete', ['activity' => $activity->id]))->assertSessionHas('status', __('crm::ui.messages.activity_completed'));

        $this->get(route('crm.opportunities.show', ['opportunity' => $opportunity->id]))
            ->assertOk()
            ->assertSee('Rénovation du hall et du bar')
            ->assertSee('Envoyer le devis')
            ->assertSee(__('crm::ui.opportunities.show.win_submit'));

        $this->post(route('crm.opportunities.win', ['opportunity' => $opportunity->id]))
            ->assertSessionHas('status', __('crm::ui.messages.opportunity_won'));
        $this->assertDatabaseHas('afreecrm_opportunity', ['id' => $opportunity->id, 'stage' => 'won']);

        $this->get(route('crm.opportunities.show', ['opportunity' => $opportunity->id]))
            ->assertOk()
            ->assertSee(__('crm::ui.opportunities.show.closed_notice'))
            ->assertDontSee(__('crm::ui.opportunities.show.win_submit'));
        $this->get(route('crm.index'))->assertOk()->assertSee(trans_choice('crm::ui.pipeline.won', 1, ['count' => 1]));
    }

    public function test_business_rules_and_validation_errors_are_reported_on_web_forms(): void
    {
        $organization = $this->createOrganization();
        $this->actingAs($this->userIn($organization, self::CRM_ALL));

        $this->from(route('crm.leads.create'))->post(route('crm.leads.store'), ['name' => ''])
            ->assertRedirect(route('crm.leads.create'))
            ->assertSessionHasErrors('name');

        $this->from(route('crm.opportunities.create'))->post(route('crm.opportunities.store'), ['title' => 'Sans origine'])
            ->assertRedirect(route('crm.opportunities.create'))
            ->assertSessionHasErrors('crm');
        $this->assertSame(0, Opportunity::query()->count());

        $this->post(route('crm.leads.store'), ['name' => 'Prospect froid']);
        $lead = Lead::query()->firstOrFail();

        $this->from(route('crm.leads.show', ['lead' => $lead->id]))
            ->post(route('crm.leads.disqualify', ['lead' => $lead->id]), ['reason' => ''])
            ->assertSessionHasErrors('reason');
        $this->post(route('crm.leads.disqualify', ['lead' => $lead->id]), ['reason' => 'Hors cible'])
            ->assertSessionHas('status', __('crm::ui.messages.lead_disqualified'));

        $this->from(route('crm.leads.show', ['lead' => $lead->id]))
            ->post(route('crm.leads.disqualify', ['lead' => $lead->id]), ['reason' => 'Encore'])
            ->assertSessionHasErrors('crm');
    }

    public function test_records_of_another_organization_are_invisible_and_immutable(): void
    {
        $acme = $this->createOrganization();
        $this->actingAs($this->userIn($acme, self::CRM_ALL));
        $this->post(route('crm.leads.store'), ['name' => 'Client Acme']);
        $lead = Lead::query()->firstOrFail();

        $this->actingAs($this->userIn($this->createOrganization(), self::CRM_ALL));

        $this->get(route('crm.leads.show', ['lead' => $lead->id]))->assertNotFound();
        $this->get(route('crm.leads.edit', ['lead' => $lead->id]))->assertNotFound();
        $this->patch(route('crm.leads.update', ['lead' => $lead->id]), ['name' => 'Piratage'])->assertNotFound();
        $this->post(route('crm.leads.activities.store', ['lead' => $lead->id]), ['type' => 'note', 'subject' => 'Espion'])->assertNotFound();
        $this->get(route('crm.leads.index'))->assertOk()->assertDontSee('Client Acme');

        $this->assertDatabaseHas('afreecrm_lead', ['id' => $lead->id, 'name' => 'Client Acme']);
        $this->assertSame(0, Activity::query()->withoutGlobalScopes()->count());
    }
}
