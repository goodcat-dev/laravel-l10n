type RouteKey = string | number;
type TranslatedBinding<Value> = Value extends object ? Value | Record<string, unknown> : Value;
type TranslatedParams<Params> = Params extends object ? {
    [Key in keyof Params]: TranslatedBinding<Params[Key]> | (Params[Key] extends RouteKey ? Readonly<Record<string, RouteKey | null>> : never);
} : never;
type LocalizedParams<Params> = Params | (TranslatedParams<Extract<Params, object>> & { lang?: string });

export type LocalizedRoutes<T> = Record<string, T> & { __canonical: T };

export type WayfinderRouteMetadata = {
    name: string;
    canonicalLocale?: string;
    locales: Readonly<Record<string, string>> & { __canonical: string };
    bindings: Readonly<Record<string, string | null>>;
};

export type MatchLocale = (locale: string, availableLocales: readonly string[]) => string | null | undefined;

export type KeyResolver = (value: object, context: {
    field: string;
    locale: string;
    parameter: string;
    route: string;
}) => RouteKey | null | undefined;

type RouteOptions = {
    getLocale?: () => string | undefined;
    matchLocale?: MatchLocale;
    keyResolver?: KeyResolver;
};

type LocalizedRoute = {
    <T extends (...args: any[]) => any>(
        routes: LocalizedRoutes<T>,
        params: LocalizedParams<Parameters<T>[0]>,
        options?: Parameters<T>[1],
    ): ReturnType<T>;
    <T extends () => any>(
        routes: LocalizedRoutes<T>,
        params?: LocalizedParams<Parameters<T>[0]>,
        options?: Parameters<T>[1],
    ): ReturnType<T>;
};

const matchLocale: MatchLocale = (locale, availableLocales) => {
    const normalizedLocale = locale.replaceAll('-', '_');
    const [language] = normalizedLocale.split('_', 1);
    let fallback;

    for (const available of availableLocales) {
        const candidate = available.replaceAll('-', '_');

        if (candidate === normalizedLocale) {
            return available;
        }

        if (candidate === language) {
            fallback = available;
        } else if (candidate.startsWith(`${language}_`)) {
            fallback ??= available;
        }
    }

    return fallback;
};

const keyResolver: KeyResolver = (value, { field, locale }) => {
    const translations = (value as Record<string, unknown>)[field];

    if (translations === null || (Array.isArray(translations) && translations.length === 0)) {
        return null;
    }

    if (typeof translations !== 'object' || Array.isArray(translations)) {
        return undefined;
    }

    const key = Object.hasOwn(translations, locale) ? (translations as Record<string, unknown>)[locale] : undefined;

    return (typeof key === 'string' && key !== '') || typeof key === 'number' ? key : null;
};

function resolveRouteParams(params: unknown, metadata: WayfinderRouteMetadata, locale: string, keyResolver: KeyResolver) {
    if (params === null || typeof params !== 'object') {
        return { params };
    }

    const bindings = Object.entries(metadata.bindings);

    if (!bindings.length) {
        return { params };
    }

    const [firstParameter, firstField] = bindings[0];
    const positional = Array.isArray(params);
    const named = params as Record<string, unknown>;
    const args = positional ? Object.fromEntries(bindings.map(([parameter], index) => [parameter, params[index]])) : named;
    const shorthand = !positional && bindings.length === 1 && firstField !== null
        && !Object.hasOwn(args, firstParameter) && Object.hasOwn(args, firstField);
    const resolved = shorthand ? { [firstParameter]: named } : { ...args };
    let replaced = false;

    for (const [parameter, field] of bindings) {
        const value = resolved[parameter];

        if (field === null || value === null || typeof value !== 'object') {
            continue;
        }

        const key = keyResolver(value, { field, locale, parameter, route: metadata.name });

        if (key === null) {
            return { missing: parameter };
        }

        if (key !== undefined) {
            resolved[parameter] = key;
            replaced = true;
        }
    }

    return { params: replaced ? resolved : params };
}

export function routeFactory({
    getLocale = () => globalThis.document?.documentElement.lang,
    matchLocale: localeMatcher = matchLocale,
    keyResolver: resolveKey = keyResolver,
}: RouteOptions = {}): LocalizedRoute {
    return function (
        routes: LocalizedRoutes<(...args: any[]) => any>,
        params?: unknown,
        options?: unknown,
    ): unknown {
        let lang: string | undefined;

        if (params !== null && typeof params === 'object' && !Array.isArray(params) && 'lang' in params) {
            ({ lang, ...params } = params as { lang?: string });
        }

        const metadata = (routes as typeof routes & { readonly __l10n?: WayfinderRouteMetadata }).__l10n;
        const locale = lang ?? getLocale();
        let selected = '__canonical';

        if (locale) {
            const available = metadata
                ? Object.entries(metadata.locales).filter(([key]) => Object.hasOwn(routes, key))
                : Object.keys(routes).filter(key => key !== '__canonical').map(key => [key, key]);
            const normalized = locale.replaceAll('-', '_');
            const exact = available.find(([, candidate]) => candidate === locale)
                ?? available.find(([, candidate]) => candidate.replaceAll('-', '_') === normalized);
            const match = exact?.[1] ?? (lang == null ? localeMatcher(locale, available.map(([, candidate]) => candidate)) : undefined);

            selected = available.find(([, candidate]) => candidate === match)?.[0] ?? selected;
        }

        if (metadata) {
            let resolved = resolveRouteParams(params, metadata, metadata.locales[selected], resolveKey);

            if (resolved.missing && selected !== '__canonical' && lang == null) {
                selected = '__canonical';
                resolved = resolveRouteParams(params, metadata, metadata.locales.__canonical, resolveKey);
            }

            if (resolved.missing) {
                throw new Error(`Missing localized route key for "${resolved.missing}" on "${metadata.name}" (${metadata.locales[selected]}).`);
            }

            params = resolved.params;
        }

        if (arguments.length === 1) {
            return routes[selected]();
        }

        return arguments.length === 2 ? routes[selected](params) : routes[selected](params, options);
    };
}

export const route = routeFactory();
