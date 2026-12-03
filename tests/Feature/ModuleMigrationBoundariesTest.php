<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Modules\Exceptions\ModuleStateException;
use Afree\Base\Modules\ManifestValidator;
use Afree\Base\Modules\ModuleDiscovery;
use Afree\Base\Modules\ModuleManager;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Activation runs module migrations for real (DatabaseMigrations, no
 * wrapping test transaction) so the rollback of a refused migration is
 * observed as in production.
 */
final class ModuleMigrationBoundariesTest extends TestCase
{
    use DatabaseMigrations;

    private ?string $modulesRoot = null;

    protected function tearDown(): void
    {
        if ($this->modulesRoot !== null) {
            (new Filesystem)->deleteDirectory($this->modulesRoot);
        }

        parent::tearDown();
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function forbiddenMigrations(): iterable
    {
        yield 'creates a table without the prefix' => [
            "Schema::create('base_backdoor', function (\$table) { \$table->id(); });",
            'base_backdoor',
        ];
        yield 'alters another module table' => [
            "Schema::table('base_users', function (\$table) { \$table->string('demo_flag')->nullable(); });",
            'base_users',
        ];
        yield 'writes into another module table' => [
            "DB::table('base_permissions')->insert(['code' => 'base.roles.steal', 'module_id' => 'afree_base', 'label' => 'x', 'created_at' => now(), 'updated_at' => now()]);",
            'base_permissions',
        ];
        yield 'adds a foreign key to another module' => [
            "Schema::create('demo_links', function (\$table) { \$table->id(); \$table->foreignUuid('organization_id')->constrained('base_organizations'); });",
            'base_organizations',
        ];
    }

    #[DataProvider('forbiddenMigrations')]
    public function test_migrations_cannot_touch_tables_outside_the_module_prefix(string $migration, string $table): void
    {
        $this->useDemoModuleWithMigration($migration);

        try {
            $this->app->make(ModuleManager::class)->activate('afree_demo');
            $this->fail('Activation should be refused.');
        } catch (ModuleStateException $exception) {
            $this->assertStringContainsString("touches table [{$table}] outside its prefix [demo_]", $exception->getMessage());
        }

        $this->assertFalse(Schema::hasTable('base_backdoor'));
        $this->assertFalse(Schema::hasColumn('base_users', 'demo_flag'));
        $this->assertFalse(Schema::hasTable('demo_probe'), 'Earlier migrations of the module are rolled back too.');
        $this->assertDatabaseMissing('base_permissions', ['code' => 'base.roles.steal']);
        $this->assertSame('error', DB::table('base_modules')->where('id', 'afree_demo')->value('state'));
    }

    public function test_migrations_may_freely_change_their_own_tables(): void
    {
        $this->useDemoModuleWithMigration(
            "Schema::table('demo_probe', function (\$table) { \$table->string('status', 64)->default('ready')->change(); \$table->index('status'); });",
        );

        $this->app->make(ModuleManager::class)->activate('afree_demo');

        $this->assertSame('active', DB::table('base_modules')->where('id', 'afree_demo')->value('state'));
    }

    private function useDemoModuleWithMigration(string $statement): void
    {
        $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'afree-modules-'.bin2hex(random_bytes(6));
        $files = new Filesystem;
        $files->copyDirectory(base_path('modules/afree_demo'), $root.'/afree_demo');
        $files->put($root.'/afree_demo/migrations/2026_12_31_000000_demo_extra.php', <<<PHP
            <?php

            use Illuminate\\Database\\Migrations\\Migration;
            use Illuminate\\Support\\Facades\\DB;
            use Illuminate\\Support\\Facades\\Schema;

            return new class extends Migration
            {
                public function up(): void
                {
                    {$statement}
                }
            };
            PHP);

        $this->modulesRoot = $root;
        $this->app->instance(ModuleDiscovery::class, new ModuleDiscovery($root, $this->app->make(ManifestValidator::class)));
        $this->app->forgetInstance(ModuleManager::class);
    }
}
