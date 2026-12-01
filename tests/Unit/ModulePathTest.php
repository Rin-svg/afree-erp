<?php

declare(strict_types=1);

namespace Tests\Unit;

use Afree\Base\Modules\Exceptions\InvalidManifestException;
use Afree\Base\Modules\ModulePath;
use PHPUnit\Framework\TestCase;

final class ModulePathTest extends TestCase
{
    public function test_relative_paths_cannot_escape_the_module_directory(): void
    {
        $this->expectException(InvalidManifestException::class);
        $this->expectExceptionMessage('must be a safe relative path');

        ModulePath::resolve(sys_get_temp_dir(), '../outside', directory: true);
    }

    public function test_declared_paths_must_exist_within_the_module_directory(): void
    {
        $this->expectException(InvalidManifestException::class);
        $this->expectExceptionMessage('does not exist inside');

        ModulePath::resolve(sys_get_temp_dir(), 'missing/routes.php', directory: false);
    }
}
