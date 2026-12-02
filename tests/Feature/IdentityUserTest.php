<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Identity\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

final class IdentityUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_belong_to_an_organization_and_store_hashed_passwords(): void
    {
        $organization = $this->createOrganization();
        $user = User::query()->create([
            'organization_id' => $organization,
            'name' => 'Awa Ndiaye',
            'email' => '  Awa.Ndiaye@Example.COM ',
            'password' => 'correct horse battery staple',
        ]);

        $this->assertTrue(Str::isUuid($user->id));
        $this->assertSame('awa.ndiaye@example.com', $user->email);
        $this->assertSame($organization, $user->organizationId());
        $this->assertNotSame('correct horse battery staple', $user->getAuthPassword());
        $this->assertTrue(Hash::check('correct horse battery staple', $user->getAuthPassword()));
        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertTrue($user->is_active, 'A new user must be active before being reloaded.');
        $this->assertTrue($user->fresh()?->is_active);
    }

    public function test_users_can_sign_in_with_a_case_insensitive_email(): void
    {
        $user = User::query()->create([
            'organization_id' => $this->createOrganization(),
            'name' => 'Paul Mbarga',
            'email' => 'paul@example.com',
            'password' => 's3cret-passphrase',
        ]);

        $this->assertFalse(Auth::attempt(['email' => 'paul@example.com', 'password' => 'wrong']));
        $this->assertTrue(Auth::attempt(['email' => 'paul@example.com', 'password' => 's3cret-passphrase']));
        $this->assertSame($user->id, Auth::id());
    }

    public function test_an_email_cannot_be_registered_twice(): void
    {
        $organization = $this->createOrganization();
        User::query()->create([
            'organization_id' => $organization,
            'name' => 'A',
            'email' => 'dup@example.com',
            'password' => 'x-password-1',
        ]);

        $this->expectException(QueryException::class);
        User::query()->create([
            'organization_id' => $organization,
            'name' => 'B',
            'email' => 'DUP@example.com',
            'password' => 'x-password-2',
        ]);
    }

    public function test_requests_run_in_the_organization_of_the_signed_in_user(): void
    {
        $this->createOrganization();
        $organization = $this->createOrganization();
        $user = User::query()->create([
            'organization_id' => $organization,
            'name' => 'Ines',
            'email' => 'ines@example.com',
            'password' => 'another-passphrase',
        ]);
        Route::middleware('afree.organization')->get(
            '/api/v1/testing/me',
            static fn (OrganizationContext $organizations): array => ['organization_id' => $organizations->require()],
        );

        $this->actingAs($user)->getJson('/api/v1/testing/me')->assertJsonPath('organization_id', $organization);
    }

    private function createOrganization(): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $id,
            'name' => 'Organisation '.substr($id, 0, 8),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }
}
