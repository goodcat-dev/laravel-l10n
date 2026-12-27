# Changelog

All notable changes to this project will be documented in this file.

## Unreleased

### Changed

- Returns `null` from the `locale()` route method on routes without `lang()`, instead of the fallback locale.
- Returns an empty array from `getTranslations()` and `null` from `getTranslation()` on routes without `lang()`.

### Removed

- Removes the deprecated `SessionLocale`; use a custom `LocaleResolver` for session-based preferences.

## v0.5.6

Released on _**2026-12-27**_.

### Fixed

- Keeps regular model keys on routes without `lang()` in Laravel releases after 13.49.

## v0.5.5

Released on _**2026-12-15**_.

### Added

- Adds `routeFactory()` with optional `getLocale`, `matchLocale` and `keyResolver` callbacks for Wayfinder and Ziggy.
- Resolves translated route keys in Wayfinder, with a default resolver for Spatie translation maps.
- Resolves translated route keys in Ziggy using its bindings and `Ziggy.canonicalLocale`.

### Changed

- Raises the minimum supported Laravel 12 version from 12.44.0 to 12.55.0.
- Wayfinder and Ziggy fall back to the base language or another region for implicit locales.

### Fixed

- Resolves positional localized model keys by route parameter name and leaves query string models to Laravel.
- Keeps internal route defaults out of locale redirects, switcher URLs and hreflang links.
- Keeps the canonical locale in Wayfinder when a regional variant exists on a route without model bindings.
- Matches explicit Ziggy locales with either hyphens or underscores, preferring the exact spelling.
- Clears the view finder cache when the locale changes so views use the new locale's templates.
- Matches regional application locales to available route translations when generating URLs.

## v0.5.4

Released on _**2026-10-24**_.

### Added

- Adds the `HasLocalizedRouteKey` contract to generate URLs with a model's route key in the target locale.
- Skips locales without a localized route key in the switcher, hreflang links and preferred locale redirect.
- Falls back to the canonical route in `route()` and `action()` when a model has no localized route key and no locale is requested.
- Adds `MissingLocalizedRouteKeyException`, thrown when an explicitly requested locale has no localized route key.
- Adds the `isCanonical()` and `isTranslation()` route methods to check a route's role in localization.
- Adds the `getTranslation()` route method to get the registered route for a single locale.

### Changed

- Registers `SetLocale` automatically in the `web` and `api` groups, before `SubstituteBindings`.
- Sets the fallback locale explicitly on localized canonical routes in every routing strategy.
- Runs `RedirectToPreferredLocale` after `SubstituteBindings`, so it redirects with the bound models.
- Resolves the requested locale in `toRoute()` too, so redirects and `URL::toRoute()` behave like `route()`.

### Removed

- Removes the internal `needsLocalization()` route method.

### Fixed

- Preserves the current query string in alternate hreflang links, including `x-default`.
- Keeps the `lang` parameter on routes without localization, so `{lang}` segments generate their URL.

## v0.5.3

Released on _**2026-10-01**_.

### Added

- Adds `RedirectToPreferredLocale` middleware with a once-per-session check that preserves locale switching.
- Exports the Wayfinder helper's `LocalizedRoutes` type for typed wrappers and composables.
- Adds `getPreferredLocales()` and an optional `$locales` argument to `getPreferredLocale()` to match the best locale.

### Changed

- `LocaleResolver::resolve()` may return a list of locales; `BrowserLocale` returns all `Accept-Language` languages.
- Stores preferred locales in `config('app.preferred_locales')`, replacing `config('app.preferred_locale')`.
- `PreferredLocaleUpdated` exposes `$locales` and `$previousLocales` lists instead of `$locale` and `$previousLocale`.

### Deprecated

- Deprecates `SessionLocale`; use a custom `LocaleResolver` for application-managed session preferences.

### Fixed

- Forwards query options and subsequent arguments in the Wayfinder route helper.
- Preserves required and optional arguments in the Wayfinder route helper's TypeScript signature.

## v0.5.2

Released on _**2026-09-25**_.

### Added

- Adds `LocalizedRoute::getTranslations()`: returns registered translations and the canonical route, keyed by locale.
- Assigns independent random `generated::` names to anonymous canonical routes and their translations.

### Changed

- URL generation, Switcher and Alternate use registered routes through `getTranslations()` instead of rebuilding them.
- An explicit `lang` selects another locale even from a localized route name; without it, its locale is preserved.
- URL helpers keep the initially resolved route when the requested locale has no registered variant.

### Fixed

- Preserves scalar and tuple arguments in the Wayfinder route helper while resolving the locale.
- Normalizes regional locale codes in alternate hreflang tags (e.g. `pt_BR` to `pt-BR`).
- Preserves the current query string when the locale switcher generates links.

### Removed

- Removes `Route::getKey()`, `Router::getByKey()` and the `key` action; canonical routes are resolved by name.

## v0.5.1

Released on _**2026-07-24**_.

### Fixed

- Preserves the custom binding key (`{post:slug}`) on localized routes, in both route matching and URL generation.
- Restores signed URL support: the URL generator now keeps the key and session resolvers, fixing signed routes.
- Fixes Wayfinder helper support for server-side rendering when `document` is unavailable.
- Fixes Ziggy helper support for Router access, explicit config, regional locales, and server-side rendering.

## v0.5.0

Released on _**2026-07-20**_.

### Added

- Adds a global `route_strategy` config option: `no_prefix`, `prefix_except_default`, `prefix`.
- Adds the `prefix` strategy: prefixes every locale and the canonical route, leaving no unprefixed URL (`/en/login`, not `/login`).
- Adds `LocalizedRoute::locale()`: the locale served by a route; routes without l10n metadata count as fallback.

### Changed

- Exports the canonical route as `__canonical` in Wayfinder output: the stub resolves the fallback without configuration.

### Fixed

- Ignores the fallback locale listed in `lang()`: fixes duplicate route names and Wayfinder's `Duplicated export` error ([#3](https://github.com/goodcat-dev/laravel-l10n/issues/3)).
- Fixes TypeScript strict compilation of the Wayfinder stub.
- Skips localized routes that collide in `no_prefix`, instead of silently overwriting the canonical route.
- Normalizes the HTML `lang` in the Wayfinder stub (`pt-BR` to `pt_BR`): region locales no longer fall back to the canonical.

### Removed

- Removes `add_locale_prefix` in favor of `route_strategy` (`true` maps to `prefix_except_default`, `false` to `no_prefix`).
- Removes `setFallbackLocale()` from the Wayfinder stub, superseded by the `__canonical` marker.

## v0.4.3

Released on _**2026-07-05**_.

### Changed

- Improves static analysis of the route, router, registrar and application mixins.
- Corrects localized application and router contract return types.
- Simplifies `lang()` to a write-only method.
- Documents `lang` as a reserved parameter name: routes defining their own `{lang}` parameter are not supported.
- `canonical()` now throws a `RouteNotFoundException` when the canonical route is not registered, instead of returning `null`.

### Fixed

- Preserves fallback, session blocking and trashed binding state on localized routes.
- Fixes `TypeError` when passing scalar parameters to `route()` and `action()`. E.g. `route('example', 5)`.
- No longer consumes (and removes) the `lang` attribute of models passed as route parameters. E.g. `route('example', $post)`.
- No longer writes the internal `key` action attribute on routes without `lang()`.
- Ziggy and Wayfinder stubs no longer mutate the caller's params object when removing `lang`.

## v0.4.2

Released on _**2026-05-28**_.

### Fixed

- Omits locale prefix from path when the domain is already translated (e.g. `es.example.com/es/ejemplo` to `es.example.com/ejemplo`).

## v0.4.1

Released on _**2026-05-21**_.

### Added

- Adds `<x-l10n::switcher />` Blade component for locale switching.
- Adds `<x-l10n::alternate />` Blade component for hreflang alternate links.
- Adds `LocalizedRoute::canonical()` method.

### Fixed

- Fixes `lang()` contract return type.
- Clarifies `add_locale_prefix` documentation.

### Removed

- Removes `getByKey()` and `refreshCanonicalLookups()` from `L10n` facade.
- Removes experimental migrate skill.

## v0.4.0

Released on _**2026-03-17**_.

### Added

- Adds experimental migrate SKILL.
- Adds Laravel 13 support.

## v0.3.3

Released on _**2026-02-07**_.

### Added

- Adds experimental support for Wayfinder and Ziggy.

## v0.3.2

Released on _**2025-12-27**_.

### Changed

- Forces `defaults`, `wheres`, `container` and `middleware` on localized routes.

## v0.3.1

Released on _**2025-12-27**_.

### Added

- Adds `L10n::is()` method for localized route matching.
- Adds `L10n` facade.
- Adds domain translations.
- Adds `SessionLocale` resolver.

## v0.3.0

Released on _**2025-12-19**_.

### Added

- Adds contracts for better type hinting.
- Adds `action()` helper.
- Adds `LocalizedRoute::makeTranslations()` method.
- Adds fluent `->lang()` method.

### Changed

- Renames `BrowserLocale` to `BrowserPreferredLocale`.
- Renames `DetectPreferredLocale` to `SetPreferredLocale`.

### Removed

- Drops support for Laravel 11.
- Removes `RouteTranslations` class.
- Removes `LocalizedRoute::getLocalizedName()` method.
- Removes localized name.
- Removes inline translations. E.g. `Route::get()->lang(['es' => 'ejemplo])`

## v0.2.0

Released on _**2025-12-04**_.

### Added

- Removes `{lang}` parameter from routes.
- Adds `l10n.php` config file.
- Auto-registers `LocalizedUrlGenerator` as `url`.

### Changed

- Moves `$localizedViewsPath` to `RegisterLocalizedViewsPath::class`.

## v0.1.3

Released on _**2025-11-25**_.

### Added

- Makes `{lang}` parameter optional.
- Sets route locale during url generation.
- Makes `{lang}` parameter invisible to controllers.
- Adds `L10n::forgetRoute()` method.

### Fixed

- Cached `{lang}` parameter during route registration.

## v0.1.2

Released on _**2025-09-22**_.

### Added

- Supports lang files.

## v0.1.1

Released on _**2025-09-01**_.

### Added

- Tests.
- Laravel Pint, CS Fixer.

## v0.1.0

Initial release.
