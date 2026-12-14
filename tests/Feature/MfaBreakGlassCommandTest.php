<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Identity\User;
use App\Security\MfaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class MfaBreakGlassCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_break_glass_mfa_reset_requires_two_operators_and_is_audited(): void
    {
        $organizationId = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $organizationId,
            'name' => 'Break-glass organization',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user = User::query()->create([
            'organization_id' => $organizationId,
            'name' => 'Locked administrator',
            'email' => 'locked-admin@example.com',
            'password' => 'a-strong-password',
        ]);
        $user->forceFill([
            'mfa_secret' => Crypt::encryptString('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'),
            'mfa_enabled_at' => now(),
        ])->save();
        $this->app->make(MfaService::class)->replaceRecoveryCodes($user);
        $token = $user->createToken('locked-admin', ['base.users.manage'])->accessToken;

        $this->artisan('afree:users:mfa-reset', [
            'email' => $user->email,
            '--incident' => 'INC-2026-001',
        ])
            ->expectsQuestion('Identifiant opérateur', 'operator-1')
            ->expectsQuestion('Identifiant du second approbateur', 'operator-2')
            ->expectsConfirmation('Réinitialiser le MFA de [locked-admin@example.com] pour l’incident [INC-2026-001] ?', 'yes')
            ->expectsOutput('MFA réinitialisé ; l’utilisateur devra le configurer à nouveau.')
            ->assertExitCode(0);

        $user->refresh();
        $this->assertNull($user->mfa_enabled_at);
        $this->assertNull($user->mfa_secret);
        $this->assertSame(1, $user->auth_version);
        $this->assertDatabaseMissing('base_personal_access_tokens', ['id' => $token->getKey()]);
        $this->assertDatabaseMissing('base_user_recovery_codes', ['user_id' => $user->id]);
        $entry = DB::table('base_audit_log')
            ->where('action', 'base.user.mfa_reset')
            ->where('subject_id', $user->id)
            ->sole();
        $this->assertSame($organizationId, $entry->organization_id);
        $this->assertSame(
            ['incident' => 'INC-2026-001', 'operator' => 'operator-1', 'approver' => 'operator-2', 'break_glass' => true],
            json_decode((string) $entry->metadata, true, flags: JSON_THROW_ON_ERROR),
        );
    }

    public function test_break_glass_reset_cannot_use_the_same_operator_twice(): void
    {
        $organizationId = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $organizationId,
            'name' => 'Break-glass organization',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user = User::query()->create([
            'organization_id' => $organizationId,
            'name' => 'Locked administrator',
            'email' => 'locked-admin@example.com',
            'password' => 'a-strong-password',
        ]);
        $user->forceFill([
            'mfa_secret' => Crypt::encryptString('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'),
            'mfa_enabled_at' => now(),
        ])->save();

        $this->artisan('afree:users:mfa-reset', [
            'email' => $user->email,
            '--incident' => 'INC-2026-002',
        ])
            ->expectsQuestion('Identifiant opérateur', 'operator-1')
            ->expectsQuestion('Identifiant du second approbateur', 'operator-1')
            ->expectsOutput('Deux identifiants opérateur distincts sont requis.')
            ->assertExitCode(1);

        $this->assertNotNull($user->fresh()?->mfa_enabled_at);
        $this->assertDatabaseMissing('base_audit_log', [
            'action' => 'base.user.mfa_reset',
            'subject_id' => $user->id,
        ]);
    }
}
