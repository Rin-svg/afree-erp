<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Contracts\Observability\CorrelationContext;
use Afree\Base\Identity\User;
use Afree\Demo\DemoServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * End-to-end scenario of the reference module through HTTP with real API
 * tokens: every piece of the core takes part in one use case.
 */
final class DemoModuleScenarioTest extends TestCase
{
    use RefreshDatabase;

    private string $acme;

    private string $globex;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_demo'])->assertSuccessful();
        $this->app->register(DemoServiceProvider::class);
        $this->acme = $this->createOrganization('Acme');
        $this->globex = $this->createOrganization('Globex');
    }

    public function test_recording_a_probe_numbers_publishes_audits_and_isolates_it(): void
    {
        $acmeToken = $this->tokenFor($this->acme, 'acme@example.com', ['demo.probe.read', 'demo.probe.create']);

        $first = $this->withToken($acmeToken)
            ->postJson('/api/v1/demo/probes', ['status' => 'ready'], [CorrelationContext::HEADER => 'req-scenario-001'])
            ->assertCreated()
            ->assertJsonPath('data.number', 'PRB-00001')
            ->assertJsonPath('data.status', 'ready');
        $this->forgetAuthentication();
        $this->withToken($acmeToken)->postJson('/api/v1/demo/probes', ['status' => 'archived'])
            ->assertCreated()
            ->assertJsonPath('data.number', 'PRB-00002');

        // Another organization has its own data and its own counter.
        $this->forgetAuthentication();
        $globexToken = $this->tokenFor($this->globex, 'globex@example.com', ['demo.probe.read', 'demo.probe.create']);
        $this->withToken($globexToken)->postJson('/api/v1/demo/probes', ['status' => 'ready'])
            ->assertJsonPath('data.number', 'PRB-00001');
        $this->forgetAuthentication();
        $this->withToken($globexToken)->getJson('/api/v1/demo/probes')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->forgetAuthentication();
        $this->withToken($acmeToken)->getJson('/api/v1/demo/probes')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.number', 'PRB-00001')
            ->assertJsonPath('data.1.number', 'PRB-00002');

        // Outbox: one event per probe, carrying the request correlation id.
        $probeId = $first->json('data.id');
        $this->assertSame(3, DB::table('base_outbox')->where('event_name', 'demo.probe_recorded')->count());
        $this->assertDatabaseHas('base_outbox', [
            'event_name' => 'demo.probe_recorded',
            'organization_id' => $this->acme,
            'correlation_id' => 'req-scenario-001',
        ]);

        // Audit: same correlation id, actor and organization.
        $audit = DB::table('base_audit_log')->where('action', 'demo.probe.recorded')->where('subject_id', $probeId)->sole();
        $this->assertSame('req-scenario-001', $audit->correlation_id);
        $this->assertSame($this->acme, $audit->organization_id);

        // The relay delivers to the module listener, per organization.
        $this->artisan('afree:outbox:relay')->expectsOutputToContain('3 published')->assertSuccessful();
        $this->assertSame(2, (int) DB::table('demo_probe_stats')->where('organization_id', $this->acme)->value('recorded'));
        $this->assertSame(1, (int) DB::table('demo_probe_stats')->where('organization_id', $this->globex)->value('recorded'));
    }

    public function test_a_refused_request_leaves_no_trace(): void
    {
        $readOnly = $this->tokenFor($this->acme, 'reader@example.com', ['demo.probe.read']);

        $this->withToken($readOnly)->postJson('/api/v1/demo/probes', ['status' => 'ready'])
            ->assertForbidden()
            ->assertHeader('Content-Type', 'application/problem+json');
        $this->forgetAuthentication();
        $writer = $this->tokenFor($this->acme, 'writer@example.com', ['demo.probe.create']);
        $this->withToken($writer)->postJson('/api/v1/demo/probes', ['status' => 'lost'])
            ->assertUnprocessable()
            ->assertJsonPath('type', 'https://afree-erp.dev/problems/validation-error');

        $this->assertSame(0, DB::table('demo_probe')->count());
        $this->assertSame(0, DB::table('base_outbox')->count());
        $this->assertSame(0, DB::table('base_audit_log')->where('action', 'demo.probe.recorded')->count());
        $this->assertSame(0, DB::table('base_document_sequences')->count());
    }

    public function test_a_disabled_module_keeps_its_data_and_resumes_its_numbering(): void
    {
        $token = $this->tokenFor($this->acme, 'acme@example.com', ['*']);
        $this->withToken($token)->postJson('/api/v1/demo/probes', ['status' => 'ready'])->assertCreated();

        $this->artisan('afree:modules:deactivate', ['module' => 'afree_demo'])->assertSuccessful();
        $this->forgetAuthentication();
        $this->withToken($token)->getJson('/api/v1/demo/probes')->assertNotFound();
        $this->assertSame(1, DB::table('demo_probe')->count());

        $this->artisan('afree:modules:activate', ['module' => 'afree_demo'])->assertSuccessful();
        $this->forgetAuthentication();
        $this->withToken($token)->postJson('/api/v1/demo/probes', ['status' => 'ready'])
            ->assertCreated()
            ->assertJsonPath('data.number', 'PRB-00002');
    }

    /**
     * @param  list<string>  $abilities
     */
    private function tokenFor(string $organization, string $email, array $abilities): string
    {
        $user = User::query()->create([
            'organization_id' => $organization,
            'name' => $email,
            'email' => $email,
            'password' => 'a-long-passphrase',
        ]);
        $roles = $this->app->make(RoleManager::class);
        $roles->assign($user, $roles->createRole($organization, 'role_'.Str::lower(Str::random(6)), 'Rôle', ['demo.probe.read', 'demo.probe.create']));
        // Auditing those role changes resolved the token guard against the
        // previous request; forget it so the next request reads its own token.
        $this->forgetAuthentication();

        return $user->createToken('scenario', $abilities)->plainTextToken;
    }

    /**
     * Several HTTP calls share one process in a test: Laravel's RequestGuard
     * keeps the user it resolved, so it is forgotten between calls (each
     * PHP-FPM request starts fresh in production).
     */
    private function forgetAuthentication(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();
    }

    private function createOrganization(string $name): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert(['id' => $id, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);

        return $id;
    }
}
