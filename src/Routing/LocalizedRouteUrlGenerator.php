<?php

namespace Goodcat\L10n\Routing;

use Goodcat\L10n\Contracts\HasLocalizedRouteKey;
use Goodcat\L10n\Contracts\LocalizedRoute;
use Goodcat\L10n\Routing\Exceptions\MissingLocalizedRouteKeyException;
use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteUrlGenerator;
use Illuminate\Support\Arr;

use function Illuminate\Support\enum_value;

/** @internal */
class LocalizedRouteUrlGenerator extends RouteUrlGenerator
{
    /**
     * @param  Route&LocalizedRoute  $route
     * @return array<int|string, mixed>
     */
    protected function formatParameters(Route $route, $parameters): array
    {
        if (! $route->isCanonical() && ! $route->isTranslation()) {
            return parent::formatParameters($route, $parameters);
        }

        $parameters = Arr::wrap($parameters);

        if (! Arr::first($parameters, static fn ($value) => $value instanceof HasLocalizedRouteKey)) {
            return parent::formatParameters($route, $parameters);
        }

        $parameters = $this->resolvePositionalParameters($route, $parameters);

        $parameters = $this->resolveBindingFields($route, $parameters);

        array_walk_recursive($parameters, static function (&$item) {
            $item = enum_value($item);
        });

        return $this->url->formatParameters($parameters);
    }

    /**
     * @param  array<int|string, mixed>  $parameters
     * @return array<int|string, mixed>
     */
    protected function resolvePositionalParameters(Route $route, array $parameters): array
    {
        $bindings = [];
        $required = [];
        $defaults = [];

        $optional = $route->getOptionalParameterNames();

        foreach ($route->parameterNames() as $index => $name) {
            $field = $route->bindingFieldFor($name);

            $defaults[$name] = $this->defaultParameters[$field ? "$name:$field" : $name] ?? null;

            if (isset($parameters[$name])) {
                $bindings[$name] = $parameters[$name];

                unset($parameters[$name]);

                continue;
            }

            $bindings[$name] = '';

            if (! isset($defaults[$name]) && ! isset($optional[$name])) {
                $required[$index] = $name;
            }
        }

        $query = array_filter($parameters, 'is_string', ARRAY_FILTER_USE_KEY);

        $positional = array_values(array_diff_key($parameters, $query));

        $targets = $this->positionalTargets($bindings, $required, count($positional));

        foreach ($targets as $index => $name) {
            $bindings[$name] = $positional[$index];
        }

        foreach ($bindings as $name => $value) {
            if ($value === '' && isset($defaults[$name])) {
                $bindings[$name] = $defaults[$name];
            }
        }

        return array_merge($bindings, $query, array_slice($positional, count($targets)));
    }

    /**
     * @param  array<string, mixed>  $bindings
     * @param  array<int, string>  $required
     * @return list<string>
     */
    private function positionalTargets(array $bindings, array $required, int $count): array
    {
        if ($count === 0) {
            return [];
        }

        if ($count === count($required)) {
            return array_values($required);
        }

        $available = array_keys($bindings, '', true);

        if ($count >= count($available)) {
            return $available;
        }

        if ($required === []) {
            return array_slice($available, -$count);
        }

        $firstRequired = array_key_first($required);
        $latestStart = count($available) - $count;
        $candidates = array_slice($bindings, min($firstRequired, $latestStart));

        return array_slice(array_keys($candidates, '', true), 0, $count);
    }

    /**
     * @param  Route&LocalizedRoute  $route
     * @param  array<int|string, mixed>  $parameters
     * @return array<int|string, mixed>
     */
    protected function resolveBindingFields(Route $route, array $parameters): array
    {
        $missing = [];

        /** @var string $locale */
        $locale = $route->locale();

        foreach ($route->parameterNames() as $name) {
            $value = $parameters[$name];

            $field = $route->bindingFieldFor($name);

            if ($value instanceof HasLocalizedRouteKey) {
                $parameters[$name] = $value->getLocalizedRouteKey($locale, $field);

                if ($parameters[$name] === null) {
                    $missing[] = $name;
                }

                continue;
            }

            if ($value instanceof UrlRoutable && $field) {
                $parameters[$name] = $value->{$field};
            }
        }

        if ($missing !== []) {
            throw MissingLocalizedRouteKeyException::forParameters($route, $missing);
        }

        return $parameters;
    }
}
