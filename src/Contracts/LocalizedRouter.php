<?php

namespace Goodcat\L10n\Contracts;

use Illuminate\Routing\RouteRegistrar;

/**
 * Describes the methods this package adds to Laravel's Router. Use it only as
 * a type, without implementing it: minor releases may add new methods.
 */
interface LocalizedRouter
{
    /**
     * @param  list<string>  $translations
     *
     * @see \Goodcat\L10n\Mixin\LocalizedRouter::lang
     */
    public function lang(array $translations = []): RouteRegistrar;
}
