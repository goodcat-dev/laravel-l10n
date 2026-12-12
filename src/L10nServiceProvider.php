<?php

namespace Goodcat\L10n;

use Closure;
use Goodcat\L10n\Contracts\LocaleMatcher;
use Goodcat\L10n\Listeners\GenerateWayfinderMetadata;
use Goodcat\L10n\Listeners\RegisterLocalizedViewsPath;
use Goodcat\L10n\Listeners\RegisterWayfinderCanonicalRoute;
use Goodcat\L10n\Middleware\RedirectToPreferredLocale;
use Goodcat\L10n\Middleware\SetLocale;
use Goodcat\L10n\Mixin\LocalizedApplication;
use Goodcat\L10n\Mixin\LocalizedRoute;
use Goodcat\L10n\Mixin\LocalizedRouter;
use Goodcat\L10n\Mixin\LocalizedRouteRegistrar;
use Goodcat\L10n\Routing\LocaleMatcher as DefaultLocaleMatcher;
use Goodcat\L10n\Routing\LocalizedUrlGenerator;
use Goodcat\L10n\Ziggy\Output;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Events\LocaleUpdated;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Routing\RouteRegistrar;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use ReflectionException;
use Tighten\Ziggy\Output\Json as ZiggyJson;
use Tighten\Ziggy\Ziggy;

class L10nServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->callAfterResolving(HttpKernel::class, function (Kernel $kernel) {
            foreach (['web', 'api'] as $group) {
                $kernel->appendMiddlewareToGroup($group, SetLocale::class);
            }

            $kernel->addToMiddlewarePriorityBefore(SubstituteBindings::class, SetLocale::class);

            $kernel->addToMiddlewarePriorityAfter(SubstituteBindings::class, RedirectToPreferredLocale::class);
        });

        $this->publishes([__DIR__.'/../config/l10n.php' => config_path('l10n.php')], 'l10n-config');

        $this->publishes([
            __DIR__.'/../resources/js/ziggy.js' => resource_path('js/l10n.js'),
        ], 'l10n-ziggy');

        $this->publishes([
            __DIR__.'/../resources/js/wayfinder.ts' => resource_path('js/l10n.ts'),
        ], 'l10n-wayfinder');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'l10n');

        Blade::componentNamespace('Goodcat\\L10n\\View\\Components', 'l10n');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/l10n'),
        ], 'l10n-views');

        $this->app->booted(function () {
            if (app()->routesAreCached()) {
                return;
            }

            app(L10n::class)->registerLocalizedRoutes();
        });

        Event::listen(LocaleUpdated::class, RegisterLocalizedViewsPath::class);
        Event::listen(CommandStarting::class, RegisterWayfinderCanonicalRoute::class);
        Event::listen(CommandFinished::class, GenerateWayfinderMetadata::class);

        if (class_exists(Ziggy::class)) {
            $this->configureZiggyOutputs();
        }
    }

    /**
     * @throws ReflectionException
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/l10n.php', 'l10n');

        $this->app->singleton(L10n::class);

        $this->app->bindIf(LocaleMatcher::class, DefaultLocaleMatcher::class);

        $this->app->singleton(LocalizedUrlGenerator::class, function (Application $app) {
            $routes = $app['router']->getRoutes();

            $app->instance('routes', $routes);

            $url = new LocalizedUrlGenerator(
                $routes,
                $app->rebinding('request', $this->requestRebinder()),
                $app['config']['app.asset_url']
            );

            $url->setSessionResolver(fn () => $app['session'] ?? null);

            $url->setKeyResolver(fn () => [
                $app['config']->get('app.key'),
                ...($app['config']->get('app.previous_keys') ?? []),
            ]);

            $app->rebinding('routes', fn ($app, $routes) => $app['url']->setRoutes($routes));

            return $url;
        });

        $this->app->alias(LocalizedUrlGenerator::class, 'url');

        Router::mixin(new LocalizedRouter);
        RouteRegistrar::mixin(new LocalizedRouteRegistrar);
        Application::mixin(new LocalizedApplication);
        Route::mixin(new LocalizedRoute);
    }

    protected function configureZiggyOutputs(): void
    {
        $config = $this->app->make(Repository::class);

        $outputs = [
            'file' => Output\File::class,
            'merge_script' => Output\MergeScript::class,
            'script' => Output\Script::class,
        ];

        if (class_exists(ZiggyJson::class)) {
            $outputs['json'] = Output\Json::class;
        }

        $config->set('ziggy.output', array_replace($outputs, $config->get('ziggy.output') ?? []));
    }

    protected function requestRebinder(): Closure
    {
        return function ($app, $request) {
            $app['url']->setRequest($request);
        };
    }
}
