<?php

namespace Goodcat\L10n\Contracts;

use Illuminate\Routing\RouteRegistrar;

/**
 * Describes the methods this package adds to Laravel's RouteRegistrar. Use it only as
 * a type, without implementing it: minor releases may add new methods.
 */
interface LocalizedRouteRegistrar
{
    /**
     * @param  list<string>  $translations
     *
     * @see \Goodcat\L10n\Mixin\LocalizedRouteRegistrar::lang
     */
    public function lang(array $translations = []): RouteRegistrar;
}
