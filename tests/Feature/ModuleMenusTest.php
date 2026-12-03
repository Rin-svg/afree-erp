<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use Afree\Base\Modules\Exceptions\InvalidManifestException;
use Afree\Base\Modules\ManifestValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class ModuleMenusTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private string $organization;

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
            'name' => 'Agent',
            'email' => 'agent@example.com',
            'password' => 'a-long-passphrase',
        ]);
    }

    public function test_the_menu_requires_authentication(): void
    {
        $this->getJson('/api/v1/base/menu')->assertUnauthorized();
    }

    public function test_an_inactive_module_contributes_no_menu_entry(): void
    {
        $this->actingAs($this->user)->getJson('/api/v1/base/menu')->assertExactJson(['data' => []]);
    }

    public function test_entries_requiring_a_missing_permission_are_hidden(): void
    {
        $this->artisan('afree:modules:activate', ['module' => 'afree_demo'])->assertSuccessful();

        $this->actingAs($this->user)->getJson('/api/v1/base/menu')->assertExactJson(['data' => [[
            'id' => 'demo.section',
            'module' => 'afree_demo',
            'label' => 'Démonstration',
            'path' => '/demo',
            'icon' => 'flask',
            'children' => [],
        ]]]);
    }

    public function test_entries_appear_with_the_permission_and_disappear_with_the_module(): void
    {
        $this->artisan('afree:modules:activate', ['module' => 'afree_demo'])->assertSuccessful();
        $roles = $this->app->make(RoleManager::class);
        $roles->assign($this->user, $roles->createRole($this->organization, 'lecteur', 'Lecteur', ['demo.probe.read']));

        $this->actingAs($this->user)->getJson('/api/v1/base/menu')
            ->assertJsonPath('data.0.children.0.id', 'demo.probes')
            ->assertJsonPath('data.0.children.0.path', '/demo/probes');

        $this->artisan('afree:modules:deactivate', ['module' => 'afree_demo'])->assertSuccessful();
        $this->app->forgetScopedInstances();

        $this->actingAs($this->user)->getJson('/api/v1/base/menu')->assertExactJson(['data' => []]);
    }

    /**
     * @return iterable<string, array{list<array<string, mixed>>, string}>
     */
    public static function invalidMenus(): iterable
    {
        yield 'foreign prefix' => [[['id' => 'sales.orders', 'label' => 'x', 'path' => '/x']], 'must start with [demo.]'];
        yield 'duplicate id' => [
            [['id' => 'demo.a', 'label' => 'x', 'path' => '/x'], ['id' => 'demo.a', 'label' => 'y', 'path' => '/y']],
            'declared twice',
        ];
        yield 'undeclared permission' => [
            [['id' => 'demo.a', 'label' => 'x', 'path' => '/x', 'permission' => 'demo.probe.delete']],
            'does not declare',
        ];
        yield 'unknown parent' => [
            [['id' => 'demo.a', 'label' => 'x', 'path' => '/x', 'parent' => 'demo.missing']],
            'unknown parent',
        ];
        yield 'external url' => [[['id' => 'demo.a', 'label' => 'x', 'path' => 'https://evil.example']], 'Manifest validation failed'];
    }

    /**
     * @param  list<array<string, mixed>>  $menus
     */
    #[DataProvider('invalidMenus')]
    public function test_inconsistent_menus_are_rejected(array $menus, string $message): void
    {
        $modulePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'afree-module-'.bin2hex(random_bytes(8));
        mkdir($modulePath);
        $manifest = json_decode((string) file_get_contents(base_path('modules/afree_demo/module.json')), flags: JSON_THROW_ON_ERROR);
        unset($manifest->routes, $manifest->migrations, $manifest->events, $manifest->openapi);
        $manifest->menus = $menus;
        file_put_contents($modulePath.'/module.json', json_encode($manifest, JSON_THROW_ON_ERROR));

        try {
            $this->expectException(InvalidManifestException::class);
            $this->expectExceptionMessage($message);
            $this->app->make(ManifestValidator::class)->validateFile($modulePath.'/module.json', $modulePath);
        } finally {
            unlink($modulePath.'/module.json');
            rmdir($modulePath);
        }
    }
}
