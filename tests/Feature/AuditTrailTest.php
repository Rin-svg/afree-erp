<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Audit\DatabaseAuditTrail;
use Afree\Base\Authorization\RoleManager;
use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Observability\CorrelationContext;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Identity\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

final class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    private string $organization;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organization = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $this->organization,
            'name' => 'Acme',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->user = User::query()->create([
            'organization_id' => $this->organization,
            'name' => 'Auditrice',
            'email' => 'audit@example.com',
            'password' => 'a-long-passphrase',
        ]);
    }

    public function test_entries_capture_actor_organization_and_correlation_id(): void
    {
        $this->actingAs($this->user);
        $correlation = $this->app->make(CorrelationContext::class)->use('job-12345678');

        $this->app->make(AuditTrail::class)->record(
            'sales.order.confirmed',
            'sales_order',
            'order-1',
            ['before' => ['status' => 'draft'], 'after' => ['status' => 'confirmed']],
        );

        $entry = DB::table('base_audit_log')->sole();
        $this->assertSame('sales.order.confirmed', $entry->action);
        $this->assertSame($this->user->id, $entry->actor_id);
        $this->assertSame($this->organization, $entry->organization_id);
        $this->assertSame($correlation, $entry->correlation_id);
        $this->assertSame(
            ['before' => ['status' => 'draft'], 'after' => ['status' => 'confirmed']],
            json_decode((string) $entry->changes, true, flags: JSON_THROW_ON_ERROR),
        );
    }

    public function test_sensitive_values_are_redacted_at_any_depth(): void
    {
        $this->app->make(AuditTrail::class)->record('base.user.updated', 'base_user', $this->user->id, [
            'after' => [
                'email' => 'audit@example.com',
                'password' => 'hunter2',
                'api' => ['ApiToken' => 'abc', 'Client_Secret' => 'xyz', 'label' => 'kept'],
            ],
        ]);

        $changes = (string) DB::table('base_audit_log')->value('changes');
        $this->assertStringNotContainsString('hunter2', $changes);
        $this->assertStringNotContainsString('abc', $changes);
        $this->assertStringNotContainsString('xyz', $changes);
        $this->assertSame(
            [
                'email' => 'audit@example.com',
                'password' => '[REDACTED]',
                'api' => ['ApiToken' => '[REDACTED]', 'Client_Secret' => '[REDACTED]', 'label' => 'kept'],
            ],
            json_decode($changes, true, flags: JSON_THROW_ON_ERROR)['after'],
        );
    }

    public function test_the_log_is_append_only_at_database_level(): void
    {
        $this->app->make(AuditTrail::class)->record('base.user.updated', 'base_user', $this->user->id);

        try {
            // A savepoint keeps PostgreSQL usable after the refused statement.
            DB::transaction(static fn (): int => DB::table('base_audit_log')->update(['action' => 'base.user.forged']));
            $this->fail('UPDATE should be refused.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('append-only', $exception->getMessage());
        }

        try {
            DB::transaction(static fn (): int => DB::table('base_audit_log')->delete());
            $this->fail('DELETE should be refused.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('append-only', $exception->getMessage());
        }

        $this->assertSame('base.user.updated', DB::table('base_audit_log')->value('action'));
    }

    public function test_entries_disappear_with_a_rolled_back_operation(): void
    {
        try {
            DB::transaction(function (): void {
                $this->app->make(AuditTrail::class)->record('base.user.updated', 'base_user', $this->user->id);

                throw new RuntimeException('use case failed');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(0, DB::table('base_audit_log')->count());
    }

    public function test_actions_must_be_dotted_lower_case_names(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->app->make(AuditTrail::class)->record('Delete Everything');
    }

    public function test_role_management_is_audited(): void
    {
        $roles = $this->app->make(RoleManager::class);
        $role = $roles->createRole($this->organization, 'auditeur', 'Auditeur', ['base.audit.read']);
        $roles->assign($this->user, $role);

        $this->assertSame(
            ['base.role.created', 'base.role.permissions_granted', 'base.user.role_assigned'],
            DB::table('base_audit_log')->orderBy('id')->pluck('action')->all(),
        );
    }

    public function test_http_requests_add_the_client_address(): void
    {
        $this->app->make(OrganizationContext::class)->set($this->organization);
        Route::post('/api/v1/testing/audited', function (AuditTrail $audit): array {
            $audit->record('base.settings.updated');

            return ['ok' => true];
        });

        // The provider resolves the request only outside the console; emulate
        // an HTTP worker by binding the trail with the current request.
        $this->app->bind(AuditTrail::class, fn ($app): AuditTrail => new DatabaseAuditTrail(
            $app['db']->connection(),
            $app->make('auth'),
            $app->make(OrganizationContext::class),
            $app->make(CorrelationContext::class),
            $app->make('request'),
            ['password'],
        ));

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->postJson('/api/v1/testing/audited', [], ['User-Agent' => 'AfreeTest/1.0'])
            ->assertOk();

        $metadata = json_decode((string) DB::table('base_audit_log')->value('metadata'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(['ip' => '203.0.113.7', 'user_agent' => 'AfreeTest/1.0'], $metadata);
    }
}
