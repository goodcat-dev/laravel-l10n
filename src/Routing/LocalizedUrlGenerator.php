<?php

namespace Goodcat\L10n\Routing;

use Goodcat\L10n\Contracts\LocaleMatcher;
use Goodcat\L10n\Contracts\LocalizedRoute;
use Goodcat\L10n\Routing\Exceptions\MissingLocalizedRouteKeyException;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteUrlGenerator;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Arr;

class LocalizedUrlGenerator extends UrlGenerator
{
    /**
     * @param  Route&LocalizedRoute  $route
     *
     * @throws UrlGenerationException
     */
    public function toRoute($route, $parameters, $absolute): string
    {
        if (! $route->isCanonical() && ! $route->isTranslation()) {
            return parent::toRoute($route, $parameters, $absolute);
        }

        $parameters = Arr::wrap($parameters);

        $lang = Arr::pull($parameters, 'lang');

        // Fallback is allowed only when the locale is resolved from the app,
        // not explicitly requested by the developer. E.g. route('post', ['lang' => 'es'])
        $canFallback = $lang === null && ! $route->isTranslation();

        $locale = $lang ?? ($route->isTranslation() ? $route->locale() : app()->getLocale());

        $translation = $route->getTranslation($locale);

        if ($translation === null && $canFallback) {
            $translations = $route->getTranslations();

            $match = app(LocaleMatcher::class)->match($locale, array_keys($translations));

            $translation = $match === null ? null : ($translations[$match] ?? null);
        }

        $translation ??= $route;

        try {
            return parent::toRoute($translation, $parameters, $absolute);
        } catch (MissingLocalizedRouteKeyException $exception) {
            if (! $canFallback || ! $translation->isTranslation()) {
                throw $exception;
            }

            return parent::toRoute($route, $parameters, $absolute);
        }
    }

    /**
     * @internal
     *
     * @param  Route&LocalizedRoute  $route
     * @param  array<int|string, mixed>  $query
     * @return array<string, string>
     *
     * @throws UrlGenerationException
     */
    public function toTranslations(Route $route, array $query = [], bool $absolute = true): array
    {
        $parameters = Arr::only($route->parameters(), $route->parameterNames()) + $query;
        $urls = [];

        foreach ($route->getTranslations() as $locale => $translation) {
            try {
                $urls[$locale] = $this->toRoute($translation, ['lang' => $locale] + $parameters, $absolute);
            } catch (MissingLocalizedRouteKeyException) {
            }
        }

        return $urls;
    }

    protected function routeUrl(): RouteUrlGenerator
    {
        return $this->routeGenerator ??= new LocalizedRouteUrlGenerator($this, $this->request);
    }
}
