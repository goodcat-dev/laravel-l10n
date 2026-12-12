<?php

use Goodcat\L10n\L10n;
use Goodcat\L10n\Listeners\GenerateWayfinderMetadata;
use Goodcat\L10n\Listeners\RegisterWayfinderCanonicalRoute;
use Goodcat\L10n\Tests\Support\Post;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\StringInput;
use Symfony\Component\Console\Output\NullOutput;

it('does not rename routes for other commands', function () {
    $route = Route::get('/example', fn () => 'Hello, World!')
        ->name('example')
        ->lang(['es']);

    app(L10n::class)->registerLocalizedRoutes();

    (new RegisterWayfinderCanonicalRoute)(
        new CommandStarting('route:list', new StringInput(''), new NullOutput)
    );

    expect($route->getName())->toBe('example');
});

it('renames canonical routes', function () {
    $localized = Route::get('/example', fn () => 'Hello, World!')
        ->name('example')
        ->lang(['es']);

    $vanilla = Route::get('/vanilla', fn () => 'Hello, World!')
        ->name('vanilla');

    app(L10n::class)->registerLocalizedRoutes();

    (new RegisterWayfinderCanonicalRoute)(
        new CommandStarting('wayfinder:generate', new StringInput(''), new NullOutput)
    );

    expect($localized->getName())
        ->toBe('example.__canonical')
        ->and($vanilla->getName())
        ->toBe('vanilla');
});

it('renames canonical routes only once', function () {
    $localized = Route::get('/example', fn () => 'Hello, World!')
        ->name('example')
        ->lang(['es']);

    app(L10n::class)->registerLocalizedRoutes();

    $event = new CommandStarting('wayfinder:generate', new StringInput(''), new NullOutput);
    $listener = new RegisterWayfinderCanonicalRoute;

    $listener($event);
    $listener($event);

    expect($localized->getName())->toBe('example.__canonical');
});

it('does not duplicate the canonical route name when the fallback locale is in lang()', function () {
    Route::get('/example', fn () => 'Hello, World!')
        ->name('example')
        ->lang(['en', 'fr']);

    app(L10n::class)->registerLocalizedRoutes();

    (new RegisterWayfinderCanonicalRoute)(
        new CommandStarting('wayfinder:generate', new StringInput(''), new NullOutput)
    );

    $names = array_filter(array_map(
        fn ($route) => $route->getName(),
        Route::getRoutes()->getRoutes()
    ));

    expect(array_count_values($names)['example.__canonical'])->toBe(1);
});

it('renames canonical cached routes', function (string $strategy) {
    config(['l10n.route_strategy' => $strategy]);

    Route::get('/example', fn () => 'Hello, World!')
        ->name('example')
        ->lang(['es']);

    Route::get('/vanilla', fn () => 'Hello, World!')
        ->name('vanilla');

    app(L10n::class)->registerLocalizedRoutes();

    /** @var RouteCollection $routes */
    $routes = Route::getRoutes();

    Route::setCompiledRoutes($routes->compile());

    (new RegisterWayfinderCanonicalRoute)(
        new CommandStarting('wayfinder:generate', new StringInput(''), new NullOutput)
    );

    $routes = app(Router::class)->getRoutes();

    expect($routes->getByName('example')?->getAction('as'))
        ->toBe('example.__canonical')
        ->and($routes->getByName('vanilla')?->getAction('as'))
        ->toBe('vanilla');
})->with([
    'no prefix' => ['no_prefix'],
    'prefix' => ['prefix'],
    'prefix except default' => ['prefix_except_default'],
]);

it('generates the canonical marker and binding metadata with Wayfinder', function (bool $cached) {
    config(['app.fallback_locale' => 'fr']);

    Route::get('/example/{post:slug}', fn (Post $post) => $post)
        ->name('admin.example')
        ->lang(['es', 'pt_BR']);

    Route::get('/help', fn () => 'Help')->name('admin.help')->lang(['fr_CA']);

    app(L10n::class)->registerLocalizedRoutes();

    if ($cached) {
        /** @var RouteCollection $routes */
        $routes = Route::getRoutes();
        Route::setCompiledRoutes($routes->compile());
    }

    $path = sys_get_temp_dir().'/laravel-l10n-wayfinder-'.bin2hex(random_bytes(8));

    try {
        $kernel = app(Kernel::class);
        $kernel->rerouteSymfonyCommandEvents();
        $input = new ArrayInput([
            'command' => 'wayfinder:generate',
            '--path' => $path,
            '--skip-actions' => true,
        ]);
        $output = new NullOutput;
        $exitCode = $kernel->handle($input, $output);

        expect($exitCode)->toBe(0);

        $module = $path.'/routes/admin/example/index.ts';
        $generated = File::get($module);

        expect($generated)
            ->toContain('export const __canonical')
            ->toContain('export const es')
            ->toContain('export const pt_BR')
            ->toContain('__canonical: Object.assign(__canonical, __canonical)')
            ->toContain('es: Object.assign(es, es)')
            ->toContain('export default example')
            ->toContain('// <l10n-wayfinder-metadata>')
            ->toContain('Object.defineProperty(example, "__l10n", { value:')
            ->toContain('"canonicalLocale":"fr"')
            ->toContain('"locales":{"__canonical":"fr","es":"es","pt_BR":"pt_BR"}')
            ->toContain('"bindings":{"post":"slug"}')
            ->toContain('// </l10n-wayfinder-metadata>');

        expect(File::get($path.'/routes/admin/help/index.ts'))
            ->toContain('"locales":{"__canonical":"fr","fr_CA":"fr_CA"}')
            ->toContain('"bindings":{}');
        expect(File::exists($path.'/l10n-wayfinder-metadata.ts'))->toBeFalse();

        File::put($module, str_replace('"bindings":{"post":"slug"}', '"bindings":{"post":"old"}', $generated));
        (new GenerateWayfinderMetadata)(new CommandFinished('wayfinder:generate', $input, $output, $exitCode));

        expect(File::get($module))->toBe($generated);
    } finally {
        File::deleteDirectory($path);
    }
})->with([false, true]);
