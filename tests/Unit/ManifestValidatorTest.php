<?php

declare(strict_types=1);

namespace Tests\Unit;

use Afree\Base\Modules\Exceptions\InvalidManifestException;
use Afree\Base\Modules\ManifestValidator;
use PHPUnit\Framework\TestCase;

final class ManifestValidatorTest extends TestCase
{
    public function test_declared_route_files_are_checked_during_manifest_validation(): void
    {
        $modulePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'afree-module-'.bin2hex(random_bytes(8));
        mkdir($modulePath);
        $manifestPath = $modulePath.DIRECTORY_SEPARATOR.'module.json';
        $manifest = json_decode(
            file_get_contents(dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'modules'.DIRECTORY_SEPARATOR.'afree_demo'.DIRECTORY_SEPARATOR.'module.json'),
            flags: JSON_THROW_ON_ERROR,
        );
        $manifest->routes->api = 'routes/missing.php';
        file_put_contents($manifestPath, json_encode($manifest, JSON_THROW_ON_ERROR));

        try {
            $validator = new ManifestValidator(
                dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'packages'.DIRECTORY_SEPARATOR.'afree-base'.DIRECTORY_SEPARATOR.'schemas'.DIRECTORY_SEPARATOR.'module.schema.json',
            );

            $this->expectException(InvalidManifestException::class);
            $this->expectExceptionMessage('Declared module file [routes/missing.php] does not exist');
            $validator->validateFile($manifestPath, $modulePath);
        } finally {
            unlink($manifestPath);
            rmdir($modulePath);
        }
    }

    public function test_declared_migration_directories_are_checked_during_manifest_validation(): void
    {
        $modulePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'afree-module-'.bin2hex(random_bytes(8));
        mkdir($modulePath);
        $manifestPath = $modulePath.DIRECTORY_SEPARATOR.'module.json';
        $manifest = json_decode(
            file_get_contents(dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'modules'.DIRECTORY_SEPARATOR.'afree_demo'.DIRECTORY_SEPARATOR.'module.json'),
            flags: JSON_THROW_ON_ERROR,
        );
        unset($manifest->routes, $manifest->openapi);
        $manifest->migrations = 'missing';
        file_put_contents($manifestPath, json_encode($manifest, JSON_THROW_ON_ERROR));

        try {
            $validator = new ManifestValidator(
                dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'packages'.DIRECTORY_SEPARATOR.'afree-base'.DIRECTORY_SEPARATOR.'schemas'.DIRECTORY_SEPARATOR.'module.schema.json',
            );

            $this->expectException(InvalidManifestException::class);
            $this->expectExceptionMessage('Declared module directory [missing] does not exist');
            $validator->validateFile($manifestPath, $modulePath);
        } finally {
            unlink($manifestPath);
            rmdir($modulePath);
        }
    }

    public function test_declared_openapi_files_are_checked_during_manifest_validation(): void
    {
        $modulePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'afree-module-'.bin2hex(random_bytes(8));
        mkdir($modulePath);
        $manifestPath = $modulePath.DIRECTORY_SEPARATOR.'module.json';
        $manifest = json_decode(
            file_get_contents(dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'modules'.DIRECTORY_SEPARATOR.'afree_demo'.DIRECTORY_SEPARATOR.'module.json'),
            flags: JSON_THROW_ON_ERROR,
        );
        unset($manifest->routes, $manifest->migrations);
        $manifest->openapi = 'docs/openapi.yaml';
        file_put_contents($manifestPath, json_encode($manifest, JSON_THROW_ON_ERROR));

        try {
            $validator = new ManifestValidator(
                dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'packages'.DIRECTORY_SEPARATOR.'afree-base'.DIRECTORY_SEPARATOR.'schemas'.DIRECTORY_SEPARATOR.'module.schema.json',
            );

            $this->expectException(InvalidManifestException::class);
            $this->expectExceptionMessage('Declared module file [docs/openapi.yaml] does not exist');
            $validator->validateFile($manifestPath, $modulePath);
        } finally {
            unlink($manifestPath);
            rmdir($modulePath);
        }
    }
}
