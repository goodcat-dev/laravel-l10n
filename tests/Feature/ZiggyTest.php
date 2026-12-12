<?php

use Goodcat\L10n\L10n;
use Goodcat\L10n\Tests\Support\Post;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tighten\Ziggy\BladeRouteGenerator;
use Tighten\Ziggy\Output\Json as ZiggyJson;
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
            ->toContain('export { Ziggy };')
            ->and($config['routes'])
            ->toHaveKeys(['example', 'example.es'])
            ->and(array_key_exists('example.en', $config['routes']))
            ->toBeFalse()
            ->and($config['routes']['example']['uri'])
            ->toBe($canonicalUri)
            ->and($config['routes']['example']['__l10n'])
            ->toBe(['canonicalLocale' => 'en'])
            ->and($config['routes']['example.es']['uri'])
            ->toBe($localizedUri)
            ->and($config['routes']['example.es']['__l10n'])
            ->toBe(['locale' => 'es']);
    } finally {
        File::delete(base_path($path));
    }
})->with([
    'no prefix' => ['no_prefix', 'example', 'ejemplo'],
    'prefix' => ['prefix', 'en/example', 'es/ejemplo'],
    'prefix except default' => ['prefix_except_default', 'example', 'es/ejemplo'],
]);

it('preserves Ziggy bindings and group filters in Blade outputs', function () {
    config([
        'app.fallback_locale' => 'fr',
        'ziggy.groups.blog' => ['blog.*'],
        'ziggy.skip-route-function' => true,
    ]);

    Route::get('/blog/{post:slug}', fn (Post $post) => $post)->name('blog.show')->lang(['it']);
    Route::get('/account', fn () => 'Account')->name('account');

    app(L10n::class)->registerLocalizedRoutes();

    $generator = new BladeRouteGenerator;
    BladeRouteGenerator::$generated = false;

    try {
        $script = $generator->generate('blog', 'nonce');
        $merge = $generator->generate('blog');

        expect($script)->toContain('nonce="nonce"', '"bindings":{"post":"slug"}', '"__l10n":{"canonicalLocale":"fr"}');
        expect($merge)->toContain('Object.assign(Ziggy.routes,', '"__l10n":{"canonicalLocale":"fr"}');
        expect(str_contains($script.$merge, '"account"'))->toBeFalse();

        if (class_exists(ZiggyJson::class)) {
            $json = $generator->generate('blog', json: true);

            expect($json)->toContain('id="ziggy-routes-json"', '"bindings":{"post":"slug"}', '"__l10n":{"canonicalLocale":"fr"}');
            expect(str_contains($json, '"account"'))->toBeFalse();
        }
    } finally {
        BladeRouteGenerator::$generated = false;
    }
});
