<?php

namespace Goodcat\L10n\Contracts;

use Illuminate\Routing\Route;

/**
 * Describes the methods this package adds to Laravel's Route. Use it only as
 * a type, without implementing it: minor releases may add new methods.
 */
interface LocalizedRoute
{
    /** @see \Goodcat\L10n\Mixin\LocalizedRoute::canonical */
    public function canonical(): Route;

    /** @see \Goodcat\L10n\Mixin\LocalizedRoute::isCanonical */
    public function isCanonical(): bool;

    /** @see \Goodcat\L10n\Mixin\LocalizedRoute::isTranslation */
    public function isTranslation(): bool;

    /**
     * @param  list<string>  $translations
     *
     * @see \Goodcat\L10n\Mixin\LocalizedRoute::lang
     */
    public function lang(array $translations = []): Route;

    /**
     * The locale served by this route, or null for
     * a route declared without `lang()`.
     *
     * @see \Goodcat\L10n\Mixin\LocalizedRoute::locale
     */
    public function locale(): ?string;

    /**
     * The registered translations and canonical route, keyed by locale. Resolves
     * through the canonical route, so it answers from any localized route.
     *
     * @return array<string, Route&LocalizedRoute>
     *
     * @see \Goodcat\L10n\Mixin\LocalizedRoute::getTranslations
     */
    public function getTranslations(string ...$locales): array;

    /**
     * @return (Route&LocalizedRoute)|null
     *
     * @see \Goodcat\L10n\Mixin\LocalizedRoute::getTranslation
     */
    public function getTranslation(string $locale): ?Route;

    /**
     * @internal
     *
     * @return array<string, Route>
     *
     * @see \Goodcat\L10n\Mixin\LocalizedRoute::makeTranslations
     */
    public function makeTranslations(): array;

    /**
     * @internal
     *
     * @see \Goodcat\L10n\Mixin\LocalizedRoute::makeTranslation
     */
    public function makeTranslation(string $locale): ?Route;
}
