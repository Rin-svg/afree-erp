<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Identity\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class WebAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_public_and_dashboard_requires_authentication(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Connectez-vous')
            ->assertSee('name="email"', false)
            ->assertSee('name="_token"', false);

        $this->get('/')
            ->assertRedirect(route('login'));
    }

    public function test_active_database_user_can_sign_in_and_last_login_is_recorded(): void
    {
        $user = $this->createUser();

        $this->post('/login', [
            'email' => '  TEST.USER@EXAMPLE.COM ',
            'password' => 'a-strong-password',
            'remember' => '1',
        ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()?->getAttribute('last_login_at'));
    }

    public function test_invalid_credentials_and_inactive_accounts_are_rejected(): void
    {
        $user = $this->createUser();

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $user->forceFill(['is_active' => false])->save();

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'a-strong-password',
        ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from('/login')->post('/login', [
                'email' => 'unknown@example.com',
                'password' => 'incorrect-password',
            ])->assertRedirect('/login');
        }

        $this->from('/login')->post('/login', [
            'email' => 'unknown@example.com',
            'password' => 'incorrect-password',
        ])->assertTooManyRequests();
    }

    public function test_logout_invalidates_the_authenticated_session(): void
    {
        $this->actingAs($this->createUser());

        $this->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_administrator_can_create_a_database_user_without_public_registration(): void
    {
        $this->artisan('afree:users:create')
            ->expectsQuestion('Nom complet', 'New Admin')
            ->expectsQuestion('Adresse e-mail', 'admin@example.com')
            ->expectsQuestion('Nom de l’organisation', 'Afree Test')
            ->expectsQuestion('Mot de passe (12 caractères minimum)', 'a-strong-password')
            ->expectsQuestion('Confirmer le mot de passe', 'a-strong-password')
            ->expectsOutput('Le compte Afree-ERP a été créé.')
            ->assertExitCode(0);

        $user = User::query()->where('email', 'admin@example.com')->firstOrFail();
        $this->assertSame('Afree Test', DB::table('base_organizations')->where('id', $user->organization_id)->value('name'));
        $this->assertDatabaseHas('base_roles', [
            'organization_id' => $user->organization_id,
            'code' => 'administrator',
            'is_administrator' => true,
        ]);
        $this->assertDatabaseHas('base_user_roles', [
            'user_id' => $user->id,
            'role_id' => DB::table('base_roles')->where('organization_id', $user->organization_id)->value('id'),
        ]);
        $this->assertGuest();
    }

    private function createUser(): User
    {
        $organizationId = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $organizationId,
            'name' => 'Organisation '.substr($organizationId, 0, 8),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->create([
            'organization_id' => $organizationId,
            'name' => 'Test User',
            'email' => 'test.user@example.com',
            'password' => 'a-strong-password',
        ]);
    }
}
