<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Identity\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_response_does_not_disclose_whether_an_account_exists(): void
    {
        Notification::fake();
        $user = $this->createUser();

        $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $user->email,
        ])->assertRedirect(route('password.request'))
            ->assertSessionHas('status', 'Si un compte correspond à cette adresse, un lien de récupération lui sera envoyé.');
        Notification::assertSentTo($user, ResetPassword::class);

        $this->from(route('password.request'))->post(route('password.email'), [
            'email' => 'unknown@example.com',
        ])->assertRedirect(route('password.request'))
            ->assertSessionHas('status', 'Si un compte correspond à cette adresse, un lien de récupération lui sera envoyé.');
        Notification::assertCount(1);
    }

    public function test_password_reset_revokes_tokens_and_sessions_without_removing_mfa(): void
    {
        Notification::fake();
        $user = $this->createUser(withMfa: true);
        $token = $user->createToken('recovery-test', ['base.audit.read'])->accessToken;
        $this->post(route('password.email'), ['email' => $user->email]);

        $plainToken = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$plainToken): bool {
            $plainToken = $notification->token;

            return true;
        });
        $this->assertIsString($plainToken);

        $this->post(route('password.update'), [
            'token' => $plainToken,
            'email' => $user->email,
            'password' => 'a-new-strong-password',
            'password_confirmation' => 'a-new-strong-password',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue(Hash::check('a-new-strong-password', $user->getAuthPassword()));
        $this->assertSame(1, $user->auth_version);
        $this->assertNotNull($user->mfa_enabled_at);
        $this->assertNotNull($user->mfa_secret);
        $this->assertDatabaseMissing('base_personal_access_tokens', ['id' => $token->getKey()]);
        $this->assertDatabaseHas('base_audit_log', [
            'action' => 'base.user.password_reset',
            'subject_id' => $user->id,
        ]);

        $this->actingAs($user)->withSession(['auth_version' => 0])->get('/')
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'a-new-strong-password',
        ])->assertRedirect(route('login.mfa'));
    }

    public function test_reset_rejects_expired_or_invalid_tokens(): void
    {
        $user = $this->createUser();

        $this->post(route('password.update'), [
            'token' => 'invalid-reset-token',
            'email' => $user->email,
            'password' => 'a-new-strong-password',
            'password_confirmation' => 'a-new-strong-password',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('a-strong-password', $user->fresh()?->getAuthPassword() ?? ''));
    }

    private function createUser(bool $withMfa = false): User
    {
        $organizationId = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $organizationId,
            'name' => 'Password recovery test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::query()->create([
            'organization_id' => $organizationId,
            'name' => 'Recovery User',
            'email' => 'recovery@example.com',
            'password' => 'a-strong-password',
        ]);
        if ($withMfa) {
            $user->forceFill([
                'mfa_secret' => Crypt::encryptString('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'),
                'mfa_enabled_at' => now(),
                'mfa_last_counter' => 1,
            ])->save();
        }

        return $user;
    }
}
