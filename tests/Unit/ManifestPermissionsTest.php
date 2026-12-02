<?php

declare(strict_types=1);

namespace Tests\Unit;

use Afree\Base\Modules\Exceptions\InvalidManifestException;
use Afree\Base\Modules\ManifestValidator;
use Afree\Base\Modules\ModuleManifest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ManifestPermissionsTest extends TestCase
{
    public function test_declared_permissions_are_exposed_by_code(): void
    {
        $manifest = $this->validate([
            ['code' => 'demo.probe.read', 'label' => 'Lire'],
            ['code' => 'demo.probe.update', 'label' => 'Modifier'],
        ]);

        $this->assertSame(
            ['demo.probe.read' => 'Lire', 'demo.probe.update' => 'Modifier'],
            $manifest->permissions(),
        );
    }

    /**
     * @return iterable<string, array{list<array{code: string, label: string}>, string}>
     */
    public static function invalidPermissions(): iterable
    {
        yield 'another module prefix' => [[['code' => 'sales.order.read', 'label' => 'x']], 'must start with [demo.]'];
        yield 'duplicate code' => [
            [['code' => 'demo.probe.read', 'label' => 'x'], ['code' => 'demo.probe.read', 'label' => 'y']],
            'declared twice',
        ];
        yield 'two segments' => [[['code' => 'demo.read', 'label' => 'x']], 'Manifest validation failed'];
        yield 'upper case' => [[['code' => 'demo.Probe.read', 'label' => 'x']], 'Manifest validation failed'];
        yield 'empty label' => [[['code' => 'demo.probe.read', 'label' => '']], 'Manifest validation failed'];
    }

    /**
     * @param  list<array{code: string, label: string}>  $permissions
     */
    #[DataProvider('invalidPermissions')]
    public function test_invalid_permissions_are_rejected(array $permissions, string $message): void
    {
        $this->expectException(InvalidManifestException::class);
        $this->expectExceptionMessage($message);

        $this->validate($permissions);
    }

    /**
     * @param  list<array{code: string, label: string}>  $permissions
     */
    private function validate(array $permissions): ModuleManifest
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
        $manifest->permissions = $permissions;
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
