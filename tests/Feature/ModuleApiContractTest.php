<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Modules\DiscoveredModule;
use Afree\Base\Modules\ModuleDiscovery;
use Afree\Base\Modules\ModuleManager;
use Afree\Base\Modules\ModulePath;
use Afree\Demo\DemoServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use PHPUnit\Framework\AssertionFailedError;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

/**
 * Every module that exposes API routes publishes an OpenAPI contract, and
 * the contract matches the routes the module really registers: no
 * undocumented endpoint, no documented endpoint that does not exist.
 */
final class ModuleApiContractTest extends TestCase
{
    use RefreshDatabase;

    private const array HTTP_METHODS = ['get', 'post', 'put', 'patch', 'delete'];

    public function test_every_module_api_matches_its_openapi_contract(): void
    {
        $modules = $this->app->make(ModuleManager::class)->validate();
        $this->assertNotEmpty($modules);

        foreach ($modules as $module) {
            $this->app->make(ModuleManager::class)->activate($module->manifest->id);
            $this->app->register($module->manifest->provider);
        }

        $this->app['router']->getRoutes()->refreshNameLookups();

        foreach ($modules as $module) {
            $this->assertModuleContract($module);
        }
    }

    private function assertModuleContract(DiscoveredModule $module): void
    {
        $id = $module->manifest->id;
        $routes = $this->moduleApiRoutes($module);
        $manifest = $module->manifest->jsonSerialize();

        if (! isset($manifest['openapi'])) {
            $this->assertSame([], $routes, "Module [{$id}] exposes API routes but declares no openapi contract.");

            return;
        }

        $file = ModulePath::resolve($module->path, $manifest['openapi'], directory: false, extensions: ['yaml', 'yml']);
        /** @var array<string, mixed> $spec */
        $spec = Yaml::parseFile($file);

        $this->assertMatchesRegularExpression('/^3\.(0|1)\.\d+$/', (string) ($spec['openapi'] ?? ''), "[{$id}] openapi version");
        $this->assertNotEmpty($spec['info']['title'] ?? null, "[{$id}] info.title");
        $this->assertNotEmpty($spec['info']['version'] ?? null, "[{$id}] info.version");
        $this->assertSame('/api/v1/'.$module->manifest->routePrefix(), $spec['servers'][0]['url'] ?? null, "[{$id}] servers[0].url");
        $this->assertAllReferencesResolve($spec, $spec, $id);

        $documented = [];
        $operationIds = [];

        foreach ($spec['paths'] ?? [] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                if (! in_array($method, self::HTTP_METHODS, true)) {
                    continue;
                }

                // Laravel registers the collection route without a trailing
                // slash, so both sides are normalized before comparing.
                $documented[] = rtrim(strtoupper($method).' '.$spec['servers'][0]['url'].$path, '/');
                $this->assertNotEmpty($operation['responses'] ?? null, "[{$id}] {$method} {$path} has no responses");
                $this->assertArrayHasKey('operationId', $operation, "[{$id}] {$method} {$path} has no operationId");
                $operationIds[] = $operation['operationId'];
            }
        }

        $this->assertSame(array_unique($operationIds), $operationIds, "[{$id}] operationId values must be unique");

        sort($documented);
        $this->assertSame($routes, $documented, "[{$id}] routes and OpenAPI paths differ");
    }

    /**
     * @return list<string> "METHOD /uri" of the module's API routes
     */
    private function moduleApiRoutes(DiscoveredModule $module): array
    {
        $prefix = 'api/v1/'.$module->manifest->routePrefix();
        $routes = [];

        /** @var Route $route */
        foreach ($this->app['router']->getRoutes()->getRoutes() as $route) {
            // The collection route has no trailing slash ("api/v1/partners").
            if ($route->uri() !== $prefix && ! str_starts_with($route->uri(), $prefix.'/')) {
                continue;
            }

            foreach ($route->methods() as $method) {
                if (in_array(strtolower($method), self::HTTP_METHODS, true)) {
                    $routes[] = $method.' /'.$route->uri();
                }
            }
        }

        sort($routes);

        return array_values(array_unique($routes));
    }

    /**
     * @param  array<array-key, mixed>  $node
     * @param  array<string, mixed>  $spec
     */
    private function assertAllReferencesResolve(array $node, array $spec, string $moduleId): void
    {
        foreach ($node as $key => $value) {
            if ($key === '$ref' && is_string($value)) {
                $this->assertStringStartsWith('#/', $value, "[{$moduleId}] only local references are allowed: {$value}");
                $target = $spec;

                foreach (explode('/', substr($value, 2)) as $segment) {
                    $this->assertIsArray($target, "[{$moduleId}] broken reference {$value}");
                    $this->assertArrayHasKey($segment, $target, "[{$moduleId}] broken reference {$value}");
                    $target = $target[$segment];
                }
            } elseif (is_array($value)) {
                $this->assertAllReferencesResolve($value, $spec, $moduleId);
            }
        }
    }

    public function test_the_checker_detects_an_undocumented_route(): void
    {
        $this->app->make(ModuleManager::class)->activate('afree_demo');
        $this->app->register(DemoServiceProvider::class);
        \Illuminate\Support\Facades\Route::get('/api/v1/demo/secret', static fn (): array => []);

        $module = null;

        foreach ($this->app->make(ModuleDiscovery::class)->discover() as $discovered) {
            if ($discovered->manifest->id === 'afree_demo') {
                $module = $discovered;
            }
        }

        $this->assertNotNull($module);

        try {
            $this->assertModuleContract($module);
        } catch (AssertionFailedError $failure) {
            $this->assertStringContainsString('routes and OpenAPI paths differ', $failure->getMessage());
            $this->assertContains('GET /api/v1/demo/secret', $this->moduleApiRoutes($module));

            return;
        }

        $this->fail('An undocumented route must be reported.');
    }
}
