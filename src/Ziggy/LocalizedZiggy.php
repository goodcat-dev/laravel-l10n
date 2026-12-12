<?php

namespace Goodcat\L10n\Ziggy;

use Goodcat\L10n\Contracts\LocalizedRoute;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Tighten\Ziggy\Ziggy;

class LocalizedZiggy extends Ziggy
{
    public function __construct(private Ziggy $ziggy) {}

    /**
     * @param  list<string>|string|null  $filters
     */
    public function filter($filters = [], mixed $include = true): self
    {
        $this->ziggy->filter($filters, $include);

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        /** @var array<string, mixed> $manifest */
        $manifest = $this->ziggy->toArray();
        $routes = app(Router::class)->getRoutes();

        foreach (array_keys($manifest['routes']) as $name) {
            /** @var (Route&LocalizedRoute)|null $route */
            $route = $routes->getByName((string) $name);

            if ($route?->isCanonical()) {
                $manifest['routes'][$name]['__l10n'] = ['canonicalLocale' => $route->locale()];
            } elseif ($route?->isTranslation()) {
                $manifest['routes'][$name]['__l10n'] = ['locale' => $route->locale()];
            }
        }

        return $manifest;
    }
}
