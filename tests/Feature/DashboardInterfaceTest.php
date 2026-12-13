<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Identity\User;
use Afree\Ui\Test\UiTestServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class DashboardInterfaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_base_dashboard_renders_without_an_active_business_module(): void
    {
        $this->actingAs($this->createUser())
            ->get('/')
            ->assertOk()
            ->assertSee('Afree-ERP')
            ->assertSee('Vue d’ensemble')
            ->assertSee('Monolithe modulaire')
            ->assertSee('Socle actif');
    }

    public function test_active_ui_test_module_renders_and_is_listed_in_the_dashboard(): void
    {
        $this->artisan('afree:modules:discover')->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_ui_test'])->assertSuccessful();
        $this->app->register(UiTestServiceProvider::class);

        $this->get('/ui-test')
            ->assertRedirect(route('login'));

        $this->actingAs($this->createUser())
            ->get('/')
            ->assertOk()
            ->assertSee('Module de test')
            ->assertSee('href="/ui-test"', escape: false);

        $this->get('/ui-test')
            ->assertOk()
            ->assertSee('Notes de l’équipe')
            ->assertSee('Ajouter une note')
            ->assertSee('Aucune note pour le moment')
            ->assertSee('css/ui-test.css');

        $this->getJson('/api/v1/ui-test/health')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'module' => 'afree_ui_test',
                    'status' => 'active',
                ],
            ]);

        $this->artisan('afree:modules:deactivate', ['module' => 'afree_ui_test'])->assertSuccessful();

        $this->get('/ui-test')->assertNotFound();
        $this->getJson('/api/v1/ui-test/health')->assertNotFound();
    }

    public function test_team_notes_are_persisted_and_isolated_by_organization(): void
    {
        $this->artisan('afree:modules:discover')->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_ui_test'])->assertSuccessful();
        $this->app->register(UiTestServiceProvider::class);

        $author = $this->createUser();
        $this->actingAs($author);

        $this->post('/ui-test/notes', ['content' => 'Préparer le point de lundi'])
            ->assertRedirect('/ui-test');

        $noteId = DB::table('afreeuitest_notes')
            ->where('organization_id', $author->organization_id)
            ->value('id');

        $this->assertDatabaseHas('afreeuitest_notes', [
            'id' => $noteId,
            'organization_id' => $author->organization_id,
            'user_id' => $author->id,
            'content' => 'Préparer le point de lundi',
        ]);
        $this->get('/ui-test')->assertSee('Préparer le point de lundi');

        $otherOrganizationUser = $this->createUser('other@example.com');
        $this->actingAs($otherOrganizationUser);
        $this->get('/ui-test')->assertDontSee('Préparer le point de lundi');
        $this->delete('/ui-test/notes/'.$noteId)->assertNotFound();
        $this->assertDatabaseHas('afreeuitest_notes', ['id' => $noteId]);

        $this->actingAs($author);
        $this->delete('/ui-test/notes/'.$noteId)->assertRedirect('/ui-test');
        $this->assertDatabaseMissing('afreeuitest_notes', ['id' => $noteId]);
    }

    private function createUser(string $email = 'test.user@example.com'): User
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
            'email' => $email,
            'password' => 'a-strong-password',
        ]);
    }
}
