<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Contracts\Testing\EventPublisherFake;
use Afree\Base\Identity\User;
use Afree\Partners\Contracts\Events\PartnerArchived as PartnerArchivedEvent;
use Afree\Partners\Contracts\Events\PartnerCreated;
use Afree\Partners\Contracts\Events\PartnerUpdated;
use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Partners\Contracts\PartnerSummary;
use Afree\Partners\PartnersServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Public contract and integration events (afree_partners, part of emilio's
 * issue #9). Other modules must never read the module's tables directly.
 */
final class PartnerContractEventsTest extends TestCase
{
    use RefreshDatabase;

    private const array ALL = [
        'partners.partner.read', 'partners.partner.create',
        'partners.partner.update', 'partners.partner.archive',
    ];

    private string $acme;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_partners'])->assertSuccessful();
        $this->app->register(PartnersServiceProvider::class);
        $this->acme = $this->createOrganization('Acme');
        $this->token = $this->tokenFor($this->acme, 'sales@acme.test', self::ALL);
    }

    public function test_the_manifest_registers_the_directory_implementation(): void
    {
        $directory = $this->app->make(PartnerDirectory::class);

        $this->assertInstanceOf(PartnerDirectory::class, $directory);
    }

    public function test_the_directory_answers_inside_the_current_organization_only(): void
    {
        $id = $this->createPartnerViaApi();
        $directory = $this->app->make(PartnerDirectory::class);
        $context = $this->app->make(OrganizationContext::class);

        $summary = $context->runAs($this->acme, static fn (): ?PartnerSummary => $directory->lookup($id));

        $this->assertInstanceOf(PartnerSummary::class, $summary);
        $this->assertSame($id, $summary->id);
        $this->assertSame('Société Ndiaye SARL', $summary->name);
        $this->assertTrue($summary->isCustomer);
        $this->assertFalse($summary->isSupplier);
        $this->assertSame('active', $summary->status);

        $this->assertTrue($context->runAs($this->acme, static fn (): bool => $directory->exists($id)));
        $this->assertNull($context->runAs($this->acme, static fn (): ?PartnerSummary => $directory->lookup((string) Str::uuid())));

        $globex = $this->createOrganization('Globex');
        $this->assertFalse($context->runAs($globex, static fn (): bool => $directory->exists($id)));
        $this->assertNull($context->runAs($globex, static fn (): ?PartnerSummary => $directory->lookup($id)));
    }

    public function test_customer_search_is_filtered_and_organization_scoped(): void
    {
        $id = $this->createPartnerViaApi();
        $directory = $this->app->make(PartnerDirectory::class);
        $context = $this->app->make(OrganizationContext::class);

        $customers = $context->runAs($this->acme, static fn (): array => $directory->searchCustomers('Ndiaye'));

        $this->assertCount(1, $customers);
        $this->assertSame($id, $customers[0]->id);

        $globex = $this->createOrganization('Globex');
        $this->assertSame([], $context->runAs($globex, static fn (): array => $directory->searchCustomers('Ndiaye')));
    }

    public function test_supplier_search_only_returns_active_suppliers_of_the_current_organization(): void
    {
        $this->createPartnerViaApi(['name' => 'Client SARL']);
        $this->withToken($this->token)->postJson('/api/v1/partners', [
            'name' => 'Grossiste Mvondo', 'is_customer' => false, 'is_supplier' => true,
        ])->assertCreated();
        $this->forgetAuthentication();
        $supplierId = (string) DB::table('afreepartners_partner')->where('name', 'Grossiste Mvondo')->value('id');
        $archivedId = (string) $this->withToken($this->token)->postJson('/api/v1/partners', [
            'name' => 'Ancien fournisseur', 'is_customer' => false, 'is_supplier' => true,
        ])->assertCreated()->json('data.id');
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/partners/{$archivedId}/archive")->assertOk();
        $this->forgetAuthentication();

        $directory = $this->app->make(PartnerDirectory::class);
        $context = $this->app->make(OrganizationContext::class);

        $suppliers = $context->runAs($this->acme, static fn (): array => $directory->searchSuppliers(null, 100));

        $this->assertCount(1, $suppliers);
        $this->assertSame($supplierId, $suppliers[0]->id);
        $this->assertTrue($suppliers[0]->isSupplier);
        $this->assertSame([], $context->runAs($this->acme, static fn (): array => $directory->searchSuppliers('inconnu')));

        $globex = $this->createOrganization('Globex');
        $this->assertSame([], $context->runAs($globex, static fn (): array => $directory->searchSuppliers(null, 100)));
    }

    public function test_created_updated_and_archived_events_are_published_after_commit(): void
    {
        $events = EventPublisherFake::install($this->app);

        $id = $this->createPartnerViaApi();

        $events->assertPublished(PartnerCreated::class, static fn (PartnerCreated $event): bool => $event->partnerId === $id && $event->isCustomer === true);
        $this->assertSame(0, DB::table('base_outbox')->count());

        $this->withToken($this->token)->patchJson("/api/v1/partners/{$id}", ['is_supplier' => true])->assertOk();
        $this->forgetAuthentication();

        $events->assertPublished(PartnerUpdated::class, static fn (PartnerUpdated $event): bool => $event->partnerId === $id);

        $this->withToken($this->token)->postJson("/api/v1/partners/{$id}/archive")->assertOk();
        $this->forgetAuthentication();

        $events->assertPublished(PartnerArchivedEvent::class, static fn (PartnerArchivedEvent $event): bool => $event->partnerId === $id);
    }

    public function test_a_refused_creation_publishes_nothing(): void
    {
        $events = EventPublisherFake::install($this->app);

        $this->withToken($this->token)->postJson('/api/v1/partners', ['name' => 'Sans rôle'])->assertUnprocessable();

        $events->assertNothingPublished();
    }

    /** @param array<string, mixed> $overrides */
    private function createPartnerViaApi(array $overrides = []): string
    {
        $id = (string) $this->withToken($this->token)->postJson('/api/v1/partners', [
            'name' => 'Société Ndiaye SARL',
            'is_customer' => true,
            ...$overrides,
        ])->assertCreated()->json('data.id');

        $this->forgetAuthentication();

        return $id;
    }

    private function createOrganization(string $name): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert(['id' => $id, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);

        return $id;
    }

    /** @param list<string> $permissions */
    private function tokenFor(string $organization, string $email, array $permissions): string
    {
        $user = User::query()->create([
            'organization_id' => $organization,
            'name' => $email,
            'email' => $email,
            'password' => 'a-long-passphrase',
        ]);
        $roles = $this->app->make(RoleManager::class);
        $roles->assign($user, $roles->createRole($organization, 'role_'.Str::lower(Str::random(6)), 'Rôle', $permissions));
        $this->forgetAuthentication();

        return $user->createToken('test', $permissions)->plainTextToken;
    }

    private function forgetAuthentication(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();
    }
}
