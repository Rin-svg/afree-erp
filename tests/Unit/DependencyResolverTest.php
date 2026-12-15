<?php

declare(strict_types=1);

namespace Tests\Unit;

use Afree\Base\Modules\DependencyResolver;
use Afree\Base\Modules\DiscoveredModule;
use Afree\Base\Modules\Exceptions\DependencyException;
use Afree\Base\Modules\ModuleManifest;
use PHPUnit\Framework\TestCase;

final class DependencyResolverTest extends TestCase
{
    public function test_required_dependencies_are_sorted_before_consumers(): void
    {
        $catalog = $this->module('afree_catalog', []);
        $sales = $this->module('afree_sales', ['afree_catalog' => '^0.1']);

        $resolved = (new DependencyResolver)->resolve([$sales, $catalog]);

        self::assertSame(['afree_catalog', 'afree_sales'], array_map(
            static fn (DiscoveredModule $module): string => $module->manifest->id,
            $resolved,
        ));
    }

    public function test_missing_required_dependencies_are_rejected(): void
    {
        $module = $this->module('afree_sales', ['afree_inventory' => '^0.1']);

        $this->expectException(DependencyException::class);
        $this->expectExceptionMessage('requires missing module [afree_inventory]');

        (new DependencyResolver)->resolve([$module]);
    }

    public function test_modules_must_target_the_supported_core_contract(): void
    {
        $module = $this->module('afree_sales', [], coreConstraint: '^0.1');

        $this->expectException(DependencyException::class);
        $this->expectExceptionMessage('requires [afree_base] ^0.1, but version [1.0.0] is available');

        (new DependencyResolver)->resolve([$module]);
    }

    public function test_cycles_are_rejected_with_the_dependency_path(): void
    {
        $alpha = $this->module('afree_alpha', ['afree_beta' => '^0.1']);
        $beta = $this->module('afree_beta', ['afree_alpha' => '^0.1']);

        $this->expectException(DependencyException::class);
        $this->expectExceptionMessage('Dependency cycle detected');

        (new DependencyResolver)->resolve([$alpha, $beta]);
    }

    public function test_missing_optional_dependencies_are_ignored(): void
    {
        $sales = $this->module('afree_sales', [], ['afree_inventory' => '^0.1']);

        $resolved = (new DependencyResolver)->resolve([$sales]);

        self::assertSame(['afree_sales'], array_map(
            static fn (DiscoveredModule $module): string => $module->manifest->id,
            $resolved,
        ));
    }

    public function test_available_optional_dependencies_are_sorted_before_consumers(): void
    {
        $sales = $this->module('afree_sales', [], ['afree_inventory' => '^0.1']);
        $inventory = $this->module('afree_inventory', []);

        $resolved = (new DependencyResolver)->resolve([$sales, $inventory]);

        self::assertSame(['afree_inventory', 'afree_sales'], array_map(
            static fn (DiscoveredModule $module): string => $module->manifest->id,
            $resolved,
        ));
    }

    public function test_independent_modules_have_a_deterministic_order(): void
    {
        $catalog = $this->module('afree_catalog', []);
        $partners = $this->module('afree_partners', []);

        $resolved = (new DependencyResolver)->resolve([$partners, $catalog]);

        self::assertSame(['afree_catalog', 'afree_partners'], array_map(
            static fn (DiscoveredModule $module): string => $module->manifest->id,
            $resolved,
        ));
    }

    /**
     * @param  array<string, string>  $dependencies
     * @param  array<string, string>  $optionalDependencies
     */
    private function module(
        string $id,
        array $dependencies,
        array $optionalDependencies = [],
        string $coreConstraint = '^1.0',
    ): DiscoveredModule {
        $name = str_replace('afree_', '', $id);
        $manifest = ModuleManifest::fromArray([
            'id' => $id,
            'name' => ucfirst($name),
            'version' => '0.1.0',
            'description' => 'Test module.',
            'namespace' => 'Afree\\'.ucfirst($name),
            'provider' => 'Afree\\'.ucfirst($name).'\\'.ucfirst($name).'ServiceProvider',
            'table_prefix' => $name.'_',
            'compatibility' => [
                'afree_erp' => '>=0.1.0 <1.0.0',
                'php' => '>=8.3 <8.6',
            ],
            'dependencies' => [
                'required' => ['afree_base' => $coreConstraint, ...$dependencies],
                'optional' => $optionalDependencies,
            ],
        ], sys_get_temp_dir());

        return new DiscoveredModule($manifest, $manifest->path);
    }
}
