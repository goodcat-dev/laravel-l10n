<?php

namespace Goodcat\L10n\Listeners;

use Goodcat\L10n\Contracts\LocalizedRoute;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Laravel\Wayfinder\Route as WayfinderRoute;
use RuntimeException;

class GenerateWayfinderMetadata
{
    private const BLOCK_START = '// <l10n-wayfinder-metadata>';

    private const BLOCK_END = '// </l10n-wayfinder-metadata>';

    public function __invoke(CommandFinished $event): void
    {
        if ($event->command !== 'wayfinder:generate' || $event->exitCode !== 0 || $event->input->getOption('skip-routes')) {
            return;
        }

        $path = $event->input->getOption('path') ?? resource_path('js');

        foreach (app(Router::class)->getRoutes()->getRoutes() as $route) {
            /** @var Route&LocalizedRoute $route */
            if (! $route->isCanonical()) {
                continue;
            }

            $wayfinder = new WayfinderRoute($route, collect(), null, null);

            $name = $wayfinder->name();

            if (! $name || ! str_ends_with($name, '.'.RegisterWayfinderCanonicalRoute::MARKER)) {
                continue;
            }

            $bindings = $wayfinder->parameters()->mapWithKeys(fn ($parameter) => [$parameter->name => $parameter->key]);

            if ($bindings->filter()->isEmpty()) {
                continue;
            }

            $routeName = Str::beforeLast($name, '.');
            $canonicalLocale = $route->locale();
            $locales = [RegisterWayfinderCanonicalRoute::MARKER => $canonicalLocale];

            /** @var array<string, string> $translations */
            $translations = $route->getAction('translations') ?? [];

            foreach (array_keys($translations) as $locale) {
                $locales[str_contains($locale, '-') ? Str::camel($locale) : $locale] = $locale;
            }

            $metadata = json_encode([
                'name' => $routeName,
                'canonicalLocale' => $canonicalLocale,
                'locales' => $locales,
                'bindings' => $bindings->all(),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

            $this->appendMetadata($path.'/routes/'.str_replace('.', '/', $routeName).'/index.ts', $metadata);
        }
    }

    private function appendMetadata(string $path, string $metadata): void
    {
        $source = File::get($path);
        $module = rtrim($source);

        if (str_ends_with($module, self::BLOCK_END)) {
            $module = Str::beforeLast($module, "\n\n".self::BLOCK_START."\n");
        }

        if (! preg_match('/^export default ([$_\p{L}][$_\p{L}\p{N}]*)[ \t]*;?\z/mu', $module, $export)) {
            throw new RuntimeException("Cannot attach L10n metadata to the Wayfinder module at [$path]: expected a default export bound to an identifier.");
        }

        $generated = $module."\n\n".self::BLOCK_START."\n"
            .'Object.defineProperty('.$export[1].', "__l10n", { value: '.$metadata." });\n"
            .self::BLOCK_END."\n";

        if ($generated !== $source) {
            File::replace($path, $generated);
        }
    }
}
