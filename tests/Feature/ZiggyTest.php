<?php

use Goodcat\L10n\L10n;
use Goodcat\L10n\Tests\Support\Post;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tighten\Ziggy\BladeRouteGenerator;
use Tighten\Ziggy\Ziggy;

beforeEach(fn () => Ziggy::clearRoutes());

it('keeps generated route names out of Ziggy', function () {
    config(['l10n.route_strategy' => 'no_prefix']);

    $canonical = Route::get('/example', fn () => 'Hello, World!')->lang(['es']);

    app(L10n::class)->registerLocalizedRoutes();

    expect(array_keys((new Ziggy)->toArray()['routes']))
        ->not->toContain($canonical->getName(), $canonical->getAction('translations')['es']);
});

it('generates localized routes with Ziggy', function (
    string $strategy,
    string $canonicalUri,
    string $localizedUri,
) {
    config(['l10n.route_strategy' => $strategy]);

    Route::get('/example', fn () => 'Hello, World!')
        ->name('example')
        ->lang(['en', 'es']);

    app(L10n::class)->registerLocalizedRoutes();

    $path = 'storage/framework/testing/ziggy-'.bin2hex(random_bytes(8)).'.js';

    try {
        Artisan::call('ziggy:generate', ['path' => $path]);

        $generated = File::get(base_path($path));

        preg_match('/^const Ziggy = (.+);$/m', $generated, $matches);

        $config = json_decode($matches[1] ?? '', true, flags: JSON_THROW_ON_ERROR);

        expect($generated)
            ->toContain('export { Ziggy };', 'Ziggy.canonicalLocale = "en";')
            ->and(str_contains($generated, '__l10n'))->toBeFalse()
            ->and($config['routes'])
            ->toHaveKeys(['example', 'example.es'])
            ->and(array_key_exists('example.en', $config['routes']))
            ->toBeFalse()
            ->and($config['routes']['example']['uri'])
            ->toBe($canonicalUri)
            ->and($config['routes']['example.es']['uri'])
            ->toBe($localizedUri);
    } finally {
        File::delete(base_path($path));
    }
})->with([
    'no prefix' => ['no_prefix', 'example', 'ejemplo'],
    'prefix' => ['prefix', 'en/example', 'es/ejemplo'],
    'prefix except default' => ['prefix_except_default', 'example', 'es/ejemplo'],
]);

it('lets the Blade layout supply the canonical locale for translated slugs', function () {
    config(['app.fallback_locale' => 'fr', 'ziggy.skip-route-function' => true]);

    Route::get('/blog/{post:slug}', fn (Post $post) => $post)->name('blog.show')->lang(['it']);

    app(L10n::class)->registerLocalizedRoutes();

    BladeRouteGenerator::$generated = false;

    try {
        $html = Blade::render(<<<'BLADE'
            @routes
            <script>
                Ziggy.canonicalLocale = @js(app()->getFallbackLocale());
            </script>
            BLADE);

        expect(substr_count($html, 'canonicalLocale'))->toBe(1)
            ->and($html)->toContain("Ziggy.canonicalLocale = 'fr';", 'blog.show.it');
    } finally {
        BladeRouteGenerator::$generated = false;
    }
});

it('writes the canonical locale once and leaves JavaScript untouched for types-only generation', function () {
    $directory = 'storage/framework/testing/ziggy-'.bin2hex(random_bytes(8));
    $path = base_path($directory.'/ziggy.js');
    File::ensureDirectoryExists(base_path($directory));
    config(['ziggy.output.path' => $directory, 'app.fallback_locale' => 'fr']);

    try {
        Artisan::call('ziggy:generate');
        expect(File::get($path))->toContain('Ziggy.canonicalLocale = "fr";');

        Artisan::call('ziggy:generate', ['path' => $directory.'/ziggy.ts']);

        $generated = File::get($path);
        expect(substr_count($generated, 'Ziggy.canonicalLocale = "fr";'))->toBe(1);

        Artisan::call('ziggy:generate', ['--types-only' => true]);

        expect(File::get($path))->toBe($generated)
            ->and(File::exists(base_path($directory.'/ziggy.d.ts')))->toBeTrue();
    } finally {
        File::deleteDirectory(base_path($directory));
    }
});
