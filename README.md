# Laravel L10n

[![Latest Version on Packagist](https://img.shields.io/packagist/v/goodcat/laravel-l10n.svg?style=flat-square)](https://packagist.org/packages/goodcat/laravel-l10n)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/goodcat-dev/laravel-l10n/test.yml?branch=main&label=test&style=flat-square)](https://github.com/goodcat-dev/laravel-l10n/actions?query=workflow%3Atest+branch%3Amain)

Define a Laravel route once and generate URLs in multiple languages, including translated paths, domains, and model slugs.

- [Quickstart](#quickstart)
- [Localized routes](#localized-routes)
- [URL generation](#url-generation)
- [Translated route keys](#translated-route-keys)
- [Locale preference](#locale-preference)
- [Helpers](#helpers)
- [Components](#components)
- [Localized views](#localized-views)
- [JavaScript URL generation](#javascript-url-generation) ([Wayfinder](#wayfinder) · [Ziggy](#ziggy))

## Quickstart

Install the package:

```sh
composer require goodcat/laravel-l10n
```

Set `APP_FALLBACK_LOCALE` in `.env` to the language of your original routes. The examples use `en`.

Add a named route in `routes/web.php`:

```php
use Illuminate\Support\Facades\Route;

Route::get('/products', fn () => app()->getLocale())
    ->name('products.catalog')
    ->lang(['es', 'it']);
```

Translate the path in `lang/es/routes.php`:

```php
<?php

return [
    'products' => 'productos',
];
```

Visit each URL to see the active locale:

| URL | Response |
| --- | --- |
| `/products` | `en` |
| `/es/productos` | `es` |
| `/it/products` | `it` |

Use the same route name to link to another language:

```blade
<a href="{{ route('products.catalog', ['lang' => 'es']) }}">Español</a>
```

## Localized routes

The original (canonical) route serves the fallback locale. List additional locales in `lang()`. Routes without `lang()` leave the application locale unchanged.

### Route groups

Use `Route::lang()` to set locales for a group. Add more locales on individual routes:

```php
Route::lang(['es', 'it'])->group(function () {
    Route::view('/about', 'about');
    Route::view('/contact', 'contact')->lang(['fr']);
});
```

### Translating route URIs

In `lang/{locale}/routes.php`, use the full original path without its leading slash. Keep the parameter names and omit binding fields such as `:slug`. Paths without a translation keep their original wording.

```php
// routes/web.php
use App\Http\Controllers\PostController;

Route::get('/articles/{post:slug}', [PostController::class, 'show'])
    ->name('posts.show')
    ->lang(['it']);
```

```php
// lang/it/routes.php
return [
    'articles/{post}' => 'articoli/{post}',
];
```

Both `/articles/hello` and `/it/articoli/hello` bind `post` by `slug`. To translate `hello` too, see [Translated route keys](#translated-route-keys).

### Route strategy

Publish the configuration:

```sh
php artisan vendor:publish --tag=l10n-config
```

Set `route_strategy` in `config/l10n.php`:

| Value | English | Spanish |
| --- | --- | --- |
| `prefix_except_default` (default) | `/products` | `/es/productos` |
| `prefix` | `/en/products` | `/es/productos` |
| `no_prefix` | `/products` | `/productos` |

With `no_prefix`, give each language a distinct path or domain. If two versions share both, only the first is available.

### Domain translations

For a route on `Route::domain('example.com')`, add the domain to the same translation file:

```php
// lang/es/routes.php
return [
    'example.com' => 'es.example.com',
    'products' => 'productos',
];
```

The Spanish URL is `https://es.example.com/productos`. A translated domain takes the place of the locale prefix.

## URL generation

Use `route()` or `action()` for the current locale. Pass `lang` to select another locale. The examples show only the path of each URL.

```php
app()->setLocale('it');

route('products.catalog'); // /it/products
route('products.catalog', ['lang' => 'en']); // /products
route('products.catalog', ['lang' => 'es']); // /es/productos

action([PostController::class, 'show'], ['post' => 'ciao', 'lang' => 'it']);
// /it/articoli/ciao
```

For the current locale, the best match is the exact locale, then the base language, then the first available variant of that language. For example, `es-MX` can use `es` or, if `es` is unavailable, `es_AR`. With no match, you get the canonical URL.

An explicit `lang` selects the exact locale. If it is unavailable on the named canonical route, you get the canonical URL. Reserve `lang` for this option on localized routes; use another name for path parameters.

## Translated route keys

For the `posts.show` route above, implement `HasLocalizedRouteKey` on `Post`. Return the slug for the requested locale, or `null` if it is missing. This example uses [spatie/laravel-translatable](https://github.com/spatie/laravel-translatable) with a JSON `slug` column:

```php
namespace App\Models;

use Goodcat\L10n\Contracts\HasLocalizedRouteKey;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Post extends Model implements HasLocalizedRouteKey
{
    use HasTranslations;

    public array $translatable = ['slug'];

    public function getLocalizedRouteKey(string $locale, ?string $field = null): ?string
    {
        return $this->getTranslations($field ?? 'slug')[$locale] ?? null;
    }

    public function resolveRouteBinding($value, $field = null): ?self
    {
        $field ??= $this->getRouteKeyName();

        if ($field !== 'slug') {
            return parent::resolveRouteBinding($value, $field);
        }

        return $this->where('slug->'.app()->getLocale(), $value)->first();
    }
}
```

Use `show(Post $post)` in `PostController`. With this binding, a slug from another language returns a 404.

```php
$post->setTranslations('slug', ['en' => 'hello-world', 'it' => 'ciao-mondo']);

route('posts.show', ['post' => $post, 'lang' => 'en']); // /articles/hello-world
route('posts.show', ['post' => $post, 'lang' => 'it']); // /it/articoli/ciao-mondo
```

### Missing localized route keys

If the Italian slug is missing and the current locale is `it`, `route('posts.show', $post)` uses the English URL. An explicit request for Italian with `lang` throws `MissingLocalizedRouteKeyException`. The same rules apply to `action()`.

When building a sitemap, skip unavailable URLs:

```php
use Goodcat\L10n\Routing\Exceptions\MissingLocalizedRouteKeyException;

$urls = [];

foreach (['en', 'it'] as $locale) {
    try {
        $urls[$locale] = route('posts.show', ['post' => $post, 'lang' => $locale]);
    } catch (MissingLocalizedRouteKeyException) {
        continue;
    }
}
```

Always provide a canonical slug. Generating the canonical URL without one throws the same exception.

## Locale preference

Add `SetPreferredLocale` to the `web` group in `bootstrap/app.php` to read the visitor's preference without changing the active locale:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->web(append: [
        \Goodcat\L10n\Middleware\SetPreferredLocale::class,
    ]);
})
```

The first available preference wins:

1. The session's `locale` value (`SessionLocale`, deprecated).
2. The authenticated user's `preferredLocale()` if the user implements `Illuminate\Contracts\Translation\HasLocalePreference`.
3. The browser's `Accept-Language` list, in preference order.

```php
app()->getPreferredLocales(); // ['es_ES', 'es', 'en']
app()->getPreferredLocale(); // 'es_ES'
app()->getPreferredLocale(['en', 'es']); // 'es'
app()->getPreferredLocale(['fr', 'it']) ?? 'fr'; // 'fr'
```

Pass a list of supported locales to get the best match for the visitor's first matching preference, or `null` if none match.

### Redirecting to the preferred locale

Add `RedirectToPreferredLocale` after `SetPreferredLocale`:

```php
$middleware->web(append: [
    \Goodcat\L10n\Middleware\SetPreferredLocale::class,
    \Goodcat\L10n\Middleware\RedirectToPreferredLocale::class,
]);
```

On the first GET request with at least two available language URLs, the visitor receives a 302 redirect if a different locale matches their preference. The check runs once per session, even if they stay on the same page. For translated domains, share the session across domains.

### Customizing resolvers

To read a preference from a cookie set by your application, implement `LocaleResolver`:

```php
namespace App\Resolvers;

use Goodcat\L10n\Resolvers\LocaleResolver;
use Illuminate\Http\Request;

class CookieLocale implements LocaleResolver
{
    public function resolve(Request $request): ?string
    {
        return $request->cookie('locale');
    }
}
```

List the resolvers in your preferred order in `AppServiceProvider`:

```php
use App\Resolvers\CookieLocale;
use Goodcat\L10n\L10n;
use Goodcat\L10n\Resolvers\BrowserLocale;
use Goodcat\L10n\Resolvers\UserLocale;

public function boot(): void
{
    L10n::$preferredLocaleResolvers = [
        new CookieLocale,
        new UserLocale,
        new BrowserLocale,
    ];
}
```

## Helpers

Set one or more preferences for the current request. `setPreferredLocale()` dispatches `PreferredLocaleUpdated`.

```php
app()->setPreferredLocale('es');
app()->setPreferredLocale(['es_ES', 'es', 'en']);
app()->isFallbackLocale('en'); // true
```

Use the original route name to match any language. On `/es/productos`:

```php
use Goodcat\L10n\Facades\L10n;

L10n::is('products.catalog'); // true
L10n::is('products.*'); // true

$route = $request->route();
$route->locale(); // 'es'
$route->isTranslation(); // true
$route->isCanonical(); // false
$route->canonical()->getName(); // 'products.catalog'
$route->getTranslation('it')?->getName(); // 'products.catalog.it'
array_keys($route->getTranslations()); // ['en', 'es', 'it']
```

`getTranslation()` requires an exact locale and returns `null` if unavailable. On routes without `lang()`, `locale()` returns `null` and `getTranslations()` returns an empty array.

## Components

Add alternate links to the `<head>` of your Blade layout and a language selector wherever visitors can switch languages:

```blade
<head>
    <x-l10n::alternate />
</head>
<body>
    <x-l10n::switcher id="locale" class="locale-select" />
</body>
```

`alternate` outputs `hreflang` links for each available language and an `x-default` link to the canonical URL. `switcher` displays a `<select>` with the current locale selected. Choosing another language opens that URL.

Both components skip missing slugs and render nothing on routes without translations.

To customize the markup, publish the templates and edit them in `resources/views/vendor/l10n/components/`:

```sh
php artisan vendor:publish --tag=l10n-views
```

## Localized views

Call `view('products')` and put language-specific templates in locale directories:

```text
resources/views/
├── products.blade.php
└── it/
    └── products.blade.php
```

With `it` active, Laravel renders `it/products.blade.php`. Other locales use `products.blade.php`.

## JavaScript URL generation

Choose [Wayfinder](#wayfinder) or [Ziggy](#ziggy). For either helper, set the current language in your Blade layout:

```blade
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
```

Omit `lang` to use the page language, or pass `lang` to request a specific locale. For example, a page in `es-MX` can use the `es` route, while an explicit `lang: 'es-MX'` uses the canonical URL if `es-MX` is unavailable.

### Wayfinder

With [Laravel Wayfinder](https://github.com/laravel/wayfinder) installed, publish the TypeScript helper and generate the named routes:

```sh
php artisan vendor:publish --tag=l10n-wayfinder
php artisan wayfinder:generate
```

Import `route` from `resources/js/l10n.ts` and pass a named route, not a controller action. Regenerate the routes after changing paths, locales, or bindings.

```ts
import { route } from '@/l10n';
import products from '@/routes/products/catalog';
import showPost from '@/routes/posts/show';

route(products, { lang: 'es' }).url; // /es/productos
products.__canonical().url; // /products

const post = { slug: { en: 'hello-world', it: 'ciao-mondo' } };
route(showPost, { post, lang: 'it' }).url; // /it/articoli/ciao-mondo
```

For routes with path parameters, pass Wayfinder options as the third argument. For typed wrappers, import `LocalizedRoutes` from `@/l10n`.

### Ziggy

With [Ziggy](https://github.com/tightenco/ziggy) installed, publish the JavaScript helper:

```sh
php artisan vendor:publish --tag=l10n-ziggy
```

Import `route` from `resources/js/l10n.js`. Use the original route name and pass the locale in `lang`. When filtering routes, include the original route and each translation you want to use.

```js
import { route } from '@/l10n';

route('products.catalog', { lang: 'es' }, false); // /es/productos

const post = { slug: { en: 'hello-world', it: 'ciao-mondo' } };
route('posts.show', { post, lang: 'it' }, false); // /it/articoli/ciao-mondo
```

Omit `false` for absolute URLs. Call `route()` without arguments to access Ziggy's router.

#### Static configuration

Run `php artisan ziggy:generate` and pass the exported configuration as the fourth argument. The default file includes `canonicalLocale`, the Laravel fallback locale used to resolve the canonical slug. Regenerate the file when the fallback locale changes.

```js
import { route } from '@/l10n';
import { Ziggy } from '@/ziggy';

const post = { slug: { en: 'hello-world', it: 'ciao-mondo' } };
route('posts.show', { post, lang: 'en' }, false, Ziggy); // /articles/hello-world
```

#### Blade

Place `@routes` before your application scripts. If you use translated slugs, set `canonicalLocale` immediately after the directive:

```blade
@routes
<script>
    Ziggy.canonicalLocale = @js(app()->getFallbackLocale());
</script>
```

#### Custom configuration and SSR

If you build the configuration in PHP, include the fallback locale alongside `routes`. Pass the resulting object as the fourth argument to `route()`. During SSR, select the current language separately with `lang` or [`routeFactory()`](#custom-locale-sources-and-matching).

```php
use Tighten\Ziggy\Ziggy;

$config = (new Ziggy)->toArray();
$config['canonicalLocale'] = app()->getFallbackLocale();
```

#### Custom file formatters

L10n respects an existing `ziggy.output.file` setting. If you keep your own formatter, include `canonicalLocale` in the configuration it exports, as shown above.

To append JavaScript to the generated file while keeping the automatic locale, extend `Goodcat\L10n\Ziggy\LocalizedFile` and call `parent::__toString()`:

```php
namespace App\Ziggy;

use Goodcat\L10n\Ziggy\LocalizedFile;

class CustomFile extends LocalizedFile
{
    public function __toString(): string
    {
        $name = json_encode(config('app.name'), JSON_THROW_ON_ERROR);

        return parent::__toString()."Ziggy.appName = {$name};\n";
    }
}
```

Set `output.file` in `config/ziggy.php` and run `php artisan ziggy:generate` again.

```php
'output' => [
    'file' => App\Ziggy\CustomFile::class,
],
```

### Translated slugs in JavaScript

Pass all available translations in the model's binding field, as in the `post.slug` examples above. If the page language has no slug, both helpers try the canonical URL. A missing slug for an explicitly selected route or for the canonical fallback throws an error.

### Custom locale sources and matching

Both helpers export `routeFactory()`. To read the locale from your app, including during server-side rendering:

```js
import { routeFactory } from '@/l10n';

const route = routeFactory({ getLocale: () => page.props.locale });
```

Use `matchLocale` to choose a language when the page locale has no exact match. Return an available locale, or `null` or `undefined` for the canonical URL. An explicit `lang` bypasses this option.

```js
const route = routeFactory({
    matchLocale: (locale, available) => available.find(lang => lang === locale.split(/[-_]/)[0]),
});
```

For a model shaped like `{ translations: { it: { slug: 'ciao' } } }`, provide a `keyResolver`:

```js
const route = routeFactory({
    keyResolver: (value, { field, locale }) => {
        if (!value.translations) return undefined;

        return value.translations[locale]?.[field] ?? null;
    },
});
```

The second argument also includes `parameter` and `route`. Return a string or number for the URL, `undefined` to pass the value through unchanged, or `null` for a missing key.
