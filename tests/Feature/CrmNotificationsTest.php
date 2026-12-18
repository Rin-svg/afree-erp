<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Testing\NotificationSenderFake;
use Afree\Base\Identity\User;
use Afree\Crm\Infrastructure\Lead;
use Afree\Crm\Notifications\CrmNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Owners, assignees and e-mail notifications of afree_crm, and the single
 * currency of the MVP.
 */
final class CrmNotificationsTest extends TestCase
{
    use CrmTestHelpers;
    use CrmTestPermissions;
    use RefreshDatabase;

    private string $acme;

    private string $token;

    private User $bob;

    private NotificationSenderFake $mails;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateCrm();
        $this->acme = $this->createOrganization('Acme');
        $this->token = $this->tokenFor($this->acme, self::CRM_ALL);
        $this->bob = $this->userIn($this->acme, self::CRM_ALL);
        $this->mails = NotificationSenderFake::install($this->app);
    }

    public function test_records_belong_to_their_creator_by_default_and_nobody_is_told_about_their_own_action(): void
    {
        $lead = $this->withToken($this->token)->postJson('/api/v1/crm/leads', ['name' => 'Awa Mbarga'])->assertCreated();
        $this->assertNotNull($lead->json('data.owner_user_id'));
        $this->assertNotSame($this->bob->id, $lead->json('data.owner_user_id'));

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson('/api/v1/crm/opportunities', ['title' => 'Affaire', 'lead_id' => $lead->json('data.id')])
            ->assertCreated()
            ->assertJsonPath('data.owner_user_id', $lead->json('data.owner_user_id'));

        $this->assertSame([], $this->mails->sent());
    }

    public function test_assigning_a_lead_or_an_opportunity_to_a_colleague_sends_them_an_email(): void
    {
        $lead = (string) $this->withToken($this->token)->postJson('/api/v1/crm/leads', ['name' => 'Fotso', 'owner_user_id' => $this->bob->id])
            ->assertCreated()
            ->assertJsonPath('data.owner_user_id', $this->bob->id)
            ->json('data.id');

        $this->assertMailTo($this->bob, 'assigned_lead', 'Fotso');

        // An opportunity of the lead inherits its owner.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson('/api/v1/crm/opportunities', ['title' => 'Parc informatique', 'lead_id' => $lead])
            ->assertCreated()
            ->assertJsonPath('data.owner_user_id', $this->bob->id);
        $this->assertMailTo($this->bob, 'assigned_opportunity', 'Parc informatique');

        // Changing the owner of a lead tells the new owner.
        $carla = $this->userIn($this->acme, self::CRM_ALL);
        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/crm/leads/{$lead}", ['owner_user_id' => $carla->id])->assertOk();
        $this->assertMailTo($carla, 'assigned_lead', 'Fotso');
    }

    public function test_the_owner_is_told_when_someone_else_wins_or_loses_their_deal(): void
    {
        $customer = $this->createPartner($this->acme);
        $won = (string) $this->withToken($this->token)->postJson('/api/v1/crm/opportunities', [
            'title' => 'Contrat annuel', 'partner_id' => $customer, 'owner_user_id' => $this->bob->id, 'amount' => '1500000',
        ])->json('data.id');
        $lost = (string) $this->withToken($this->token)->postJson('/api/v1/crm/opportunities', [
            'title' => 'Petit lot', 'partner_id' => $customer, 'owner_user_id' => $this->bob->id,
        ])->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/opportunities/{$won}/win")->assertOk();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/opportunities/{$lost}/lose", ['reason' => 'Budget gelé'])->assertOk();

        $this->assertMailTo($this->bob, 'opportunity_won', 'Contrat annuel');
        $this->assertMailTo($this->bob, 'opportunity_lost', 'Petit lot');
        $this->mails->assertSent(CrmNotification::class, static fn (object $to, $n): bool => $n instanceof CrmNotification
            && $n->kind === 'opportunity_lost' && in_array('Raison : Budget gelé', $n->lines, true));
    }

    public function test_an_activity_assigned_to_a_colleague_is_announced_but_a_note_is_not(): void
    {
        $lead = (string) $this->withToken($this->token)->postJson('/api/v1/crm/leads', ['name' => 'Fotso'])->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/leads/{$lead}/activities", [
            'type' => 'call', 'subject' => 'Rappeler M. Fotso', 'due_at' => '2027-01-05T10:00:00+01:00', 'assigned_user_id' => $this->bob->id,
        ])->assertCreated()->assertJsonPath('data.assigned_user_id', $this->bob->id);
        $this->assertMailTo($this->bob, 'assigned_activity', 'Rappeler M. Fotso');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/leads/{$lead}/activities", [
            'type' => 'note', 'subject' => 'Client intéressé', 'assigned_user_id' => $this->bob->id,
        ])->assertCreated();
        $this->assertCount(1, $this->mails->sent());
    }

    public function test_only_active_users_of_the_organization_can_be_owners(): void
    {
        $stranger = $this->userIn($this->createOrganization('Globex'), self::CRM_ALL);

        foreach ([(string) Str::uuid(), $stranger->id] as $owner) {
            $this->forgetAuthentication();
            $this->withToken($this->token)->postJson('/api/v1/crm/leads', ['name' => 'Refusé', 'owner_user_id' => $owner])->assertUnprocessable();
        }

        $this->assertDatabaseMissing('afreecrm_lead', ['name' => 'Refusé']);
        $this->assertSame([], $this->mails->sent());
    }

    public function test_the_crm_works_in_a_single_currency(): void
    {
        $customer = $this->createPartner($this->acme);

        $this->withToken($this->token)->postJson('/api/v1/crm/opportunities', ['title' => 'En euros', 'partner_id' => $customer, 'currency' => 'EUR'])
            ->assertUnprocessable();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson('/api/v1/crm/opportunities', ['title' => 'En francs', 'partner_id' => $customer, 'currency' => 'xaf'])
            ->assertCreated()
            ->assertJsonPath('data.currency', 'XAF');
    }

    public function test_owners_and_assignees_are_chosen_and_shown_in_the_web_interface(): void
    {
        $alice = $this->userIn($this->acme, self::CRM_ALL);
        $alice->forceFill(['name' => 'Alice Ngo'])->save();
        $this->bob->forceFill(['name' => 'Bob Etoa'])->save();
        $this->actingAs($alice);

        $this->get(route('crm.leads.create'))->assertOk()->assertSee('Alice Ngo')->assertSee('Bob Etoa')->assertSee(__('crm::ui.common.owner'));

        $this->post(route('crm.leads.store'), ['name' => 'Fotso', 'owner_user_id' => $this->bob->id])
            ->assertSessionHas('status', __('crm::ui.messages.lead_created'));
        $lead = Lead::query()->where('name', 'Fotso')->firstOrFail();
        $this->assertSame($this->bob->id, $lead->owner_user_id);
        $this->assertMailTo($this->bob, 'assigned_lead', 'Fotso');

        $this->post(route('crm.leads.activities.store', ['lead' => $lead->id]), [
            'type' => 'call', 'subject' => 'Premier appel', 'assigned_user_id' => $this->bob->id,
        ])->assertSessionHas('status', __('crm::ui.messages.activity_added'));

        $this->get(route('crm.leads.show', ['lead' => $lead->id]))
            ->assertOk()
            ->assertSee('Bob Etoa')
            ->assertSee(__('crm::ui.activities.assigned_to', ['name' => 'Bob Etoa']))
            ->assertSee(__('crm::ui.activities.assignee'));

        $this->get(route('crm.opportunities.create'))->assertOk()->assertSee(__('crm::ui.opportunities.form.currency_hint'));
    }

    private function assertMailTo(User $user, string $kind, string $mention): void
    {
        $this->mails->assertSent(CrmNotification::class, fn (object $to, $n): bool => $n instanceof CrmNotification
            && $n->kind === $kind
            && $this->recipientIs($to, $user)
            && str_contains($n->subject.' '.implode(' ', $n->lines), $mention));
    }

    private function recipientIs(object $to, User $user): bool
    {
        return $to instanceof AnonymousNotifiable && array_key_exists($user->email, (array) $to->routeNotificationFor('mail'));
    }
}
