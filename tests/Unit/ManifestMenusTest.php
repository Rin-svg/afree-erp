<?php

declare(strict_types=1);

namespace Tests\Unit;

use Afree\Base\Modules\Exceptions\InvalidManifestException;
use Afree\Base\Modules\ManifestValidator;
use Afree\Base\Modules\ModuleManifest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ManifestMenusTest extends TestCase
{
    public function test_declared_menus_are_exposed_by_the_manifest(): void
    {
        $menus = [
            [
                'id' => 'demo.probes',
                'label' => 'Probes',
                'route' => 'demo.probes',
                'permission' => 'demo.probe.read',
            ],
        ];

        $this->assertSame($menus, $this->validate($menus)->menus());
    }

    /**
     * @return iterable<string, array{list<array{id: string, label: string, route: string, permission?: string}>, string}>
     */
    public static function invalidMenus(): iterable
    {
        yield 'another module prefix' => [
            [['id' => 'sales.orders', 'label' => 'Orders', 'route' => 'sales.orders']],
            'must start with [demo.]',
        ];
        yield 'duplicate id' => [
            [
                ['id' => 'demo.home', 'label' => 'Home', 'route' => 'demo.health'],
                ['id' => 'demo.home', 'label' => 'Home again', 'route' => 'demo.health'],
            ],
            'declared twice',
        ];
        yield 'undeclared permission' => [
            [[
                'id' => 'demo.probes',
                'label' => 'Probes',
                'route' => 'demo.probes',
                'permission' => 'demo.probe.update',
            ]],
            'references undeclared permission',
        ];
        yield 'invalid route name' => [
            [['id' => 'demo.home', 'label' => 'Home', 'route' => '../home']],
            'Manifest validation failed',
        ];
    }

    /**
     * @param  list<array{id: string, label: string, route: string, permission?: string}>  $menus
     */
    #[DataProvider('invalidMenus')]
    public function test_invalid_menus_are_rejected(array $menus, string $message): void
    {
        $this->expectException(InvalidManifestException::class);
        $this->expectExceptionMessage($message);

        $this->validate($menus);
    }

    /**
     * @param  list<array{id: string, label: string, route: string, permission?: string}>  $menus
     */
    private function validate(array $menus): ModuleManifest
    {
        $root = dirname(__DIR__, 2);
        $modulePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'afree-module-'.bin2hex(random_bytes(8));
        mkdir($modulePath);
        $manifestPath = $modulePath.DIRECTORY_SEPARATOR.'module.json';
        $manifest = json_decode(
            (string) file_get_contents($root.'/modules/afree_demo/module.json'),
            flags: JSON_THROW_ON_ERROR,
        );
        unset($manifest->routes, $manifest->migrations, $manifest->openapi);
        $manifest->menus = $menus;
        file_put_contents($manifestPath, json_encode($manifest, JSON_THROW_ON_ERROR));

        try {
            return (new ManifestValidator($root.'/packages/afree-base/schemas/module.schema.json'))
                ->validateFile($manifestPath, $modulePath);
        } finally {
            unlink($manifestPath);
            rmdir($modulePath);
        }
    }
}
