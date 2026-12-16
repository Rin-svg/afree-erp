<?php

declare(strict_types=1);

namespace Afree\Base;

use Afree\Base\Audit\DatabaseAuditTrail;
use Afree\Base\Authorization\PermissionCatalog;
use Afree\Base\Authorization\RbacAuthorizer;
use Afree\Base\Console\ModulesActivateCommand;
use Afree\Base\Console\ModulesDeactivateCommand;
use Afree\Base\Console\ModulesDiscoverCommand;
use Afree\Base\Console\ModulesInstallCommand;
use Afree\Base\Console\ModulesMakeCommand;
use Afree\Base\Console\ModulesUpdateCommand;
use Afree\Base\Console\ModulesValidateCommand;
use Afree\Base\Console\OutboxRelayCommand;
use Afree\Base\Console\OutboxReplayCommand;
use Afree\Base\Console\TokensIssueCommand;
use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Events\Idempotency;
use Afree\Base\Contracts\Identity\AccountAdministration;
use Afree\Base\Contracts\Modules\ModuleServiceProvider;
use Afree\Base\Contracts\Navigation\MenuCatalog;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Base\Contracts\Notifications\NotificationSender;
use Afree\Base\Contracts\Numbering\DocumentNumberer;
use Afree\Base\Contracts\Observability\CorrelationContext;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Contracts\Settings\ModuleSettings;
use Afree\Base\Contracts\Storage\ModuleStorage;
use Afree\Base\Events\Inbox\DatabaseIdempotency;
use Afree\Base\Events\Outbox\OutboxEventPublisher;
use Afree\Base\Events\Outbox\OutboxSettings;
use Afree\Base\Http\Middleware\AssignCorrelationId;
use Afree\Base\Http\Middleware\EnsureActiveUser;
use Afree\Base\Http\Middleware\EnsureModuleIsActive;
use Afree\Base\Http\Middleware\RequireMfaForPrivilegedUser;
use Afree\Base\Http\Middleware\ResolveOrganization;
use Afree\Base\Http\Problems\ProblemDetailsRenderer;
use Afree\Base\Identity\EloquentAccountAdministration;
use Afree\Base\Identity\PersonalAccessToken;
use Afree\Base\Modules\DatabaseModuleRegistry;
use Afree\Base\Modules\DependencyResolver;
use Afree\Base\Modules\LaravelModuleMigrator;
use Afree\Base\Modules\ManifestValidator;
use Afree\Base\Modules\ModuleDiscovery;
use Afree\Base\Modules\ModuleManager;
use Afree\Base\Modules\ModuleMigrator;
use Afree\Base\Modules\ModuleRegistry;
use Afree\Base\Modules\TablePrefixGuard;
use Afree\Base\Navigation\ModuleMenuCatalog;
use Afree\Base\Navigation\ModuleNavigation;
use Afree\Base\Notifications\LaravelNotificationSender;
use Afree\Base\Numbering\LockingDocumentNumberer;
use Afree\Base\Observability\ContextCorrelation;
use Afree\Base\Organizations\ContextOrganization;
use Afree\Base\Settings\DatabaseModuleSettings;
use Afree\Base\Storage\LaravelModuleStorage;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Exceptions\Handler as FoundationExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;
use Throwable;

final class AfreeBaseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ManifestValidator::class, fn (): ManifestValidator => new ManifestValidator(
            __DIR__.'/../schemas/module.schema.json',
        ));

        $this->app->singleton(ModuleDiscovery::class, fn ($app): ModuleDiscovery => new ModuleDiscovery(
            $app->basePath('modules'),
            $app->make(ManifestValidator::class),
        ));

        $this->app->singleton(
            DependencyResolver::class,
            fn (): DependencyResolver => new DependencyResolver(
                ['afree_base' => ModuleServiceProvider::CONTRACT_VERSION],
                (string) config('afree.version'),
            ),
        );
        $this->app->singleton(ModuleRegistry::class, fn ($app): ModuleRegistry => new DatabaseModuleRegistry(
            $app['db']->connection(),
        ));
        $this->app->singleton(CorrelationContext::class, ContextCorrelation::class);
        $this->app->singleton(OrganizationContext::class, ContextOrganization::class);
        $this->app->bind(ResolveOrganization::class, fn ($app): ResolveOrganization => new ResolveOrganization(
            $app->make(OrganizationContext::class),
            $app->make('auth'),
            $app['db']->connection(),
            (bool) config('afree.organizations.single_organization_fallback', true),
            config('auth.guards.sanctum') !== null ? ['sanctum'] : [],
        ));
        $this->app->singleton(ProblemDetailsRenderer::class, fn ($app): ProblemDetailsRenderer => new ProblemDetailsRenderer(
            $app->make(CorrelationContext::class),
            (bool) config('app.debug'),
        ));
        $this->app->scoped(RbacAuthorizer::class, fn ($app): RbacAuthorizer => new RbacAuthorizer(
            $app['db']->connection(),
            $app->make(ModuleRegistry::class),
        ));
        $this->app->scoped(Authorizer::class, fn ($app): Authorizer => $app->make(RbacAuthorizer::class));
        $this->app->bind(AuditTrail::class, fn ($app): AuditTrail => new DatabaseAuditTrail(
            $app['db']->connection(),
            $app->make('auth'),
            $app->make(OrganizationContext::class),
            $app->make(CorrelationContext::class),
            $app->runningInConsole() ? null : $app->make('request'),
            array_values(array_map('strval', (array) config('afree.audit.sensitive_keys', []))),
        ));
        $this->app->singleton(EventPublisher::class, fn ($app): EventPublisher => new OutboxEventPublisher(
            $app['db']->connection(),
            $app->make(OrganizationContext::class),
            $app->make(CorrelationContext::class),
        ));
        $this->app->singleton(DocumentNumberer::class, fn ($app): DocumentNumberer => new LockingDocumentNumberer(
            $app['db']->connection(),
            $app->make(OrganizationContext::class),
        ));
        $this->app->singleton(Idempotency::class, fn ($app): Idempotency => new DatabaseIdempotency(
            $app['db']->connection(),
        ));
        $this->app->bind(Navigation::class, ModuleNavigation::class);
        $this->app->bind(AccountAdministration::class, EloquentAccountAdministration::class);
        $this->app->singleton(MenuCatalog::class, ModuleMenuCatalog::class);
        $this->app->singleton(NotificationSender::class, LaravelNotificationSender::class);
        $this->app->singleton(ModuleSettings::class, fn ($app): ModuleSettings => new DatabaseModuleSettings(
            $app['db']->connection(),
            $app->make(OrganizationContext::class),
        ));
        $this->app->singleton(ModuleStorage::class, fn ($app): ModuleStorage => new LaravelModuleStorage(
            $app->make('filesystem'),
            $app->make(OrganizationContext::class),
        ));
        $this->app->singleton(OutboxSettings::class, fn (): OutboxSettings => OutboxSettings::fromConfig(
            (array) config('afree.outbox', []),
        ));
        $this->app->singleton(TablePrefixGuard::class, function (): TablePrefixGuard {
            $repository = config('database.migrations', 'migrations');

            return new TablePrefixGuard(is_array($repository) ? (string) ($repository['table'] ?? 'migrations') : (string) $repository);
        });
        $this->app->singleton(ModuleMigrator::class, LaravelModuleMigrator::class);
        $this->app->singleton(ModuleManager::class, fn ($app): ModuleManager => new ModuleManager(
            $app->make(ModuleDiscovery::class),
            $app->make(DependencyResolver::class),
            $app->make(ModuleRegistry::class),
            $app->make(ModuleMigrator::class),
            $app['db']->connection(),
            $app->make(PermissionCatalog::class),
        ));
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
        RateLimiter::for('api', static fn ($request): Limit => Limit::perMinute(
            $request->user() ? 120 : 60,
        )->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
        $this->app['router']->aliasMiddleware('afree.module', EnsureModuleIsActive::class);
        $this->app['router']->aliasMiddleware('afree.active', EnsureActiveUser::class);
        $this->app['router']->aliasMiddleware('afree.mfa', RequireMfaForPrivilegedUser::class);
        $this->app['router']->aliasMiddleware('afree.organization', ResolveOrganization::class);
        $this->registerHttpConcerns();
        $this->registerPermissionGate();

        if ($this->app->runningInConsole()) {
            $this->commands([
                ModulesActivateCommand::class,
                ModulesDeactivateCommand::class,
                ModulesDiscoverCommand::class,
                ModulesInstallCommand::class,
                ModulesMakeCommand::class,
                ModulesUpdateCommand::class,
                ModulesValidateCommand::class,
                OutboxRelayCommand::class,
                OutboxReplayCommand::class,
                TokensIssueCommand::class,
            ]);

            $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
                $schedule->command('afree:outbox:relay')->everyMinute()->withoutOverlapping();
                $this->registerActiveModuleProviders();
            });
        }

        if ($this->app->runningInConsole()) {
            return;
        }

        $this->app->booted(function (): void {
            $this->registerActiveModuleProviders();
        });
    }

    private function registerActiveModuleProviders(): void
    {
        if (! Schema::hasTable('base_modules')) {
            return;
        }

        foreach ($this->app->make(ModuleManager::class)->activeModules() as $module) {
            $this->app->register($module->manifest->provider);
        }
    }

    /**
     * Permission codes become Gate abilities. Other abilities (policies,
     * Gate::define) are left untouched by returning null.
     */
    private function registerPermissionGate(): void
    {
        $this->app->make(Gate::class)->before(
            function (?Authenticatable $user, string $ability): ?bool {
                if (preg_match(Authorizer::PERMISSION_PATTERN, $ability) !== 1) {
                    return null;
                }

                return $this->app->make(Authorizer::class)->allows($user, $ability);
            },
        );
    }

    private function registerHttpConcerns(): void
    {
        $this->app->make(HttpKernel::class)->prependMiddleware(AssignCorrelationId::class);

        // Must come after the HTTP kernel is resolved: resolving it applies
        // Laravel's default guest redirect to route('login'), which this
        // project does not define. API clients are never redirected; the
        // AuthenticationException becomes a 401 problem document. Web pages
        // go to the login route once one exists.
        Authenticate::redirectUsing(static function (Request $request): ?string {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            return Route::has('login') ? route('login') : '/';
        });

        $this->callAfterResolving(ExceptionHandler::class, function (ExceptionHandler $handler): void {
            if (! $handler instanceof FoundationExceptionHandler) {
                return;
            }

            $handler->renderable(
                fn (Throwable $exception, Request $request): ?JsonResponse => $this->app
                    ->make(ProblemDetailsRenderer::class)
                    ->render($exception, $request),
            );
        });
    }
}
