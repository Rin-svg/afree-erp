<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Contracts\Testing\EventPublisherFake;
use Afree\Crm\Contracts\Events\LeadConverted;
use Afree\Crm\Contracts\Events\LeadCreated;
use Afree\Crm\Contracts\Events\OpportunityCreated;
use Afree\Crm\Contracts\Events\OpportunityLost;
use Afree\Crm\Contracts\Events\OpportunityStageChanged;
use Afree\Crm\Contracts\Events\OpportunityWon;
use Afree\Crm\Contracts\OpportunityDirectory;
use Afree\Crm\Contracts\OpportunitySummary;
use Afree\Crm\Http\Web\MoneyFormat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Public contract and integration events of afree_crm. Other modules (sales,
 * reporting) must never read the module's tables directly.
 */
final class CrmContractEventsTest extends TestCase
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

    public function test_the_manifest_registers_the_directory_and_it_stays_inside_the_organization(): void
    {
        $customer = $this->createPartner($this->acme);
        $id = (string) $this->withToken($this->token)->postJson('/api/v1/crm/opportunities', [
            'title' => 'Contrat de maintenance',
            'partner_id' => $customer,
            'amount' => '750000',
        ])->assertCreated()->json('data.id');

        $directory = $this->app->make(OpportunityDirectory::class);
        $context = $this->app->make(OrganizationContext::class);

        $summary = $context->runAs($this->acme, static fn (): ?OpportunitySummary => $directory->lookup($id));

        $this->assertInstanceOf(OpportunitySummary::class, $summary);
        $this->assertSame('Contrat de maintenance', $summary->title);
        $this->assertSame($customer, $summary->partnerId);
        $this->assertTrue($summary->amount->equals(Money::of('750000.00', 'XAF')));
        $this->assertFalse($summary->isWon());
        $this->assertNull($context->runAs($this->acme, static fn (): ?OpportunitySummary => $directory->lookup((string) Str::uuid())));

        $globex = $this->createOrganization('Globex');
        $this->assertFalse($context->runAs($globex, static fn (): bool => $directory->exists($id)));
        $this->assertNull($context->runAs($globex, static fn (): ?OpportunitySummary => $directory->lookup($id)));
    }

    public function test_the_sales_cycle_publishes_versioned_events_after_commit(): void
    {
        $events = EventPublisherFake::install($this->app);
        $customer = $this->createPartner($this->acme);

        $lead = (string) $this->withToken($this->token)->postJson('/api/v1/crm/leads', ['name' => 'Awa Mbarga', 'source' => 'event'])
            ->assertCreated()->json('data.id');
        $events->assertPublished(LeadCreated::class, static fn (LeadCreated $event): bool => $event->leadId === $lead && $event->source === 'event');

        $this->forgetAuthentication();
        $opportunity = (string) $this->withToken($this->token)->postJson("/api/v1/crm/leads/{$lead}/convert", [
            'partner_id' => $customer,
            'opportunity' => ['title' => 'Premier contrat', 'amount' => '100.00'],
        ])->assertOk()->json('data.opportunity.id');

        $events->assertPublished(LeadConverted::class, static fn (LeadConverted $event): bool => $event->partnerId === $customer && $event->opportunityId === $opportunity);
        $events->assertPublished(OpportunityCreated::class, static fn (OpportunityCreated $event): bool => $event->opportunityId === $opportunity && $event->amount === '100.00');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/opportunities/{$opportunity}/stage", ['stage' => 'negotiation'])->assertOk();
        $events->assertPublished(OpportunityStageChanged::class, static fn (OpportunityStageChanged $event): bool => $event->fromStage === 'prospecting' && $event->toStage === 'negotiation');

        // Moving to the current stage changes nothing and publishes nothing.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/opportunities/{$opportunity}/stage", ['stage' => 'negotiation'])->assertOk();
        $events->assertPublished(OpportunityStageChanged::class, times: 1);

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/opportunities/{$opportunity}/win")->assertOk();
        $events->assertPublished(OpportunityWon::class, static fn (OpportunityWon $event): bool => $event->partnerId === $customer && $event->currency === 'XAF');
        $events->assertNotPublished(OpportunityLost::class);

        $this->assertSame('crm.opportunity_won', OpportunityWon::eventName());
        $this->assertSame(1, OpportunityWon::eventVersion());
    }

    public function test_a_refused_conversion_publishes_nothing(): void
    {
        $lead = (string) $this->withToken($this->token)->postJson('/api/v1/crm/leads', ['name' => 'Awa'])->json('data.id');
        $events = EventPublisherFake::install($this->app);

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/crm/leads/{$lead}/convert", [
            'partner_id' => (string) Str::uuid(),
            'opportunity' => ['title' => 'Jamais ouverte'],
        ])->assertUnprocessable();

        $events->assertNothingPublished();
        $this->assertDatabaseMissing('afreecrm_opportunity', ['title' => 'Jamais ouverte']);
    }

    public function test_amounts_are_displayed_without_floats(): void
    {
        $this->assertSame("1\u{202F}500\u{202F}000,50 XAF", MoneyFormat::display('1500000.50', 'XAF', 'fr'));
        $this->assertSame('1,500,000.50 XAF', MoneyFormat::display('1500000.50', 'XAF', 'en'));
        $this->assertSame('0.00 EUR', MoneyFormat::display('0.00', 'EUR', 'en'));
    }
}
