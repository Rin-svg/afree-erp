<?php

declare(strict_types=1);

namespace Afree\Base\Console;

use Illuminate\Console\Command;
use RuntimeException;

final class ModulesMakeCommand extends Command
{
    protected $signature = 'afree:modules:make {module : Module id in the form afree_<name>}';

    protected $description = 'Scaffold a module that follows the Afree-ERP module contract.';

    public function handle(): int
    {
        $moduleId = (string) $this->argument('module');

        if ($moduleId === 'afree_base' || preg_match('/\Aafree_[a-z]+(?:_[a-z]+)*\z/', $moduleId) !== 1) {
            $this->components->error('Module id must match afree_<lowercase_name>.');

            return self::FAILURE;
        }

        $modulePath = base_path('modules/'.$moduleId);

        if (file_exists($modulePath) || is_link($modulePath)) {
            $this->components->error("Module path already exists [{$modulePath}].");

            return self::FAILURE;
        }

        $nameParts = explode('_', substr($moduleId, strlen('afree_')));
        $className = implode('', array_map('ucfirst', $nameParts));
        $namespace = 'Afree\\'.implode('\\', array_map('ucfirst', $nameParts));
        $packageName = 'afree/'.str_replace('_', '-', substr($moduleId, strlen('afree_')));
        $routePrefix = str_replace('_', '-', substr($moduleId, strlen('afree_')));
        $tablePrefix = 'afree'.implode('', $nameParts).'_';
        $provider = $namespace.'\\'.$className.'ServiceProvider';

        if (strlen($tablePrefix) > 32) {
            $this->components->error('Generated table prefix exceeds the 32-character module contract limit.');

            return self::FAILURE;
        }

        $temporaryPath = base_path('modules/.'.$moduleId.'-'.bin2hex(random_bytes(6)));

        if (! mkdir($temporaryPath, 0755)) {
            throw new RuntimeException("Unable to create temporary module directory [{$temporaryPath}].");
        }

        try {
            foreach (['src', 'routes', 'migrations'] as $directory) {
                if (! mkdir($temporaryPath.'/'.$directory)) {
                    throw new RuntimeException("Unable to create generated module directory [{$directory}].");
                }
            }

            $manifest = [
                '$schema' => '../../packages/afree-base/schemas/module.schema.json',
                'id' => $moduleId,
                'name' => $className,
                'version' => '0.1.0',
                'description' => 'Afree-ERP business module.',
                'authors' => [['name' => 'Afree-ERP contributors']],
                'namespace' => $namespace,
                'provider' => $provider,
                'table_prefix' => $tablePrefix,
                'compatibility' => [
                    'afree_erp' => '>=0.1.0 <1.0.0',
                    'php' => '>=8.3 <8.6',
                ],
                'dependencies' => [
                    'required' => ['afree_base' => '^1.0'],
                    'optional' => new \stdClass,
                ],
                'routes' => [
                    'api' => 'routes/api.php',
                    'prefix' => $routePrefix,
                ],
                'migrations' => 'migrations',
            ];

            $composer = [
                'name' => $packageName,
                'description' => 'Afree-ERP module '.$moduleId,
                'type' => 'library',
                'version' => '0.1.0',
                'require' => [
                    'php' => '>=8.3 <8.6',
                    'afree/base' => '^1.0',
                    'illuminate/support' => '^12.0',
                ],
                'autoload' => [
                    'psr-4' => [$namespace.'\\' => 'src/'],
                ],
            ];

            $files = [
                'module.json' => json_encode(
                    $manifest,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
                ).PHP_EOL,
                'composer.json' => json_encode(
                    $composer,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
                ).PHP_EOL,
                'src/'.$className.'ServiceProvider.php' => $this->providerContents($namespace, $className, $moduleId),
                'routes/api.php' => $this->routeContents($moduleId),
                'migrations/README.md' => "# {$className} migrations\n\nAdd reversible, prefixed migrations for this module here.\n",
                'README.md' => $this->readmeContents($moduleId, $packageName),
            ];

            foreach ($files as $relativePath => $contents) {
                if (file_put_contents($temporaryPath.'/'.$relativePath, $contents, LOCK_EX) === false) {
                    throw new RuntimeException("Unable to write generated module file [{$relativePath}].");
                }
            }

            if (! rename($temporaryPath, $modulePath)) {
                throw new RuntimeException("Unable to move generated module into place [{$modulePath}].");
            }
        } catch (\Throwable $exception) {
            $this->removeTemporaryDirectory($temporaryPath);

            throw $exception;
        }

        $this->info("Module [{$moduleId}] was created at [{$modulePath}].");
        $this->line("Add modules/{$moduleId} as a Composer path repository and require [{$packageName}:0.1.0].");

        return self::SUCCESS;
    }

    private function providerContents(string $namespace, string $className, string $moduleId): string
    {
        return <<<PHP
            <?php

            declare(strict_types=1);

            namespace {$namespace};

            use Afree\\Base\\Contracts\\Modules\\ModuleServiceProvider;

            final class {$className}ServiceProvider extends ModuleServiceProvider
            {
                public static function declaredModuleId(): string
                {
                    return '{$moduleId}';
                }
            }
            PHP.PHP_EOL;
    }

    private function routeContents(string $moduleId): string
    {
        return <<<PHP
            <?php

            declare(strict_types=1);

            use Illuminate\\Support\\Facades\\Route;

            Route::get('/health', static fn (): array => [
                'data' => [
                    'module' => '{$moduleId}',
                    'status' => 'active',
                ],
            ]);
            PHP.PHP_EOL;
    }

    private function readmeContents(string $moduleId, string $packageName): string
    {
        return <<<MARKDOWN
            # {$moduleId}

            Afree-ERP business module generated from the module contract.

            Add this directory as a Composer `path` repository in the root `composer.json`,
            require `{$packageName}:0.1.0`, then run `composer update {$packageName}`.
            Validate and install the module with:

            ```bash
            php artisan afree:modules:validate
            php artisan afree:modules:install {$moduleId}
            php artisan afree:modules:activate {$moduleId}
            ```

            Run pending module migrations after upgrading its package with:

            ```bash
            php artisan afree:modules:update {$moduleId}
            ```
            MARKDOWN.PHP_EOL;
    }

    private function removeTemporaryDirectory(string $path): void
    {
        foreach (new \FilesystemIterator($path) as $entry) {
            if ($entry->isDir() && ! $entry->isLink()) {
                $this->removeTemporaryDirectory($entry->getPathname());
            } else {
                unlink($entry->getPathname());
            }
        }

        rmdir($path);
    }
}
