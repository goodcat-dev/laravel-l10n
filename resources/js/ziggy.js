import { route as ziggy } from '../../vendor/tightenco/ziggy';

function matchLocale(locale, availableLocales) {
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
}

function keyResolver(value, { field, locale }) {
    const translations = value[field];

    if (translations === null || (Array.isArray(translations) && translations.length === 0)) {
        return null;
    }

    if (typeof translations !== 'object' || Array.isArray(translations)) {
        return undefined;
    }

    const key = Object.hasOwn(translations, locale) ? translations[locale] : undefined;

    return (typeof key === 'string' && key !== '') || typeof key === 'number' ? key : null;
}

function getZiggyConfig() {
    if (typeof Ziggy !== 'undefined') {
        return Ziggy;
    }

    if (!globalThis.Ziggy) {
        ziggy();
    }

    return globalThis.Ziggy;
}

function resolveRouteParams(params, definition, defaults, locale, route, keyResolver) {
    const bindings = definition?.bindings;

    if (!locale || !bindings || !params || typeof params !== 'object') {
        return { params };
    }

    const segments = (definition.parameters ?? Object.keys(bindings)).filter(name => !defaults?.[name]);
    let values = params;

    if (Array.isArray(params)) {
        values = params.reduce((values, value, index) => {
            if (index < segments.length) {
                return { ...values, [segments[index]]: value };
            }

            return typeof value === 'object' ? { ...values, ...value } : { ...values, [value]: '' };
        }, {});
    } else if (segments.length === 1 && !Object.hasOwn(params, segments[0])
        && (Object.hasOwn(params, Object.values(bindings)[0]) || Object.hasOwn(params, 'id'))) {
        values = { [segments[0]]: params };
    }

    const resolved = { ...values };
    let replaced = false;

    for (const [parameter, field] of Object.entries(bindings)) {
        const value = resolved[parameter];

        if (!value || typeof value !== 'object' || Array.isArray(value)) {
            continue;
        }

        const key = keyResolver(value, { field, locale, parameter, route });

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
} = {}) {
    return function (name, params, absolute = true, config) {
        if (name === undefined) {
            return ziggy(name, params, absolute, config);
        }

        let lang;

        if (params && typeof params === 'object' && !Array.isArray(params) && 'lang' in params) {
            ({ lang, ...params } = params);
        }

        const manifest = config ?? getZiggyConfig();
        const routes = manifest?.routes ?? {};
        const { canonicalLocale, locale: translationLocale } = routes[name]?.__l10n ?? {};
        const locale = translationLocale ?? lang ?? getLocale();
        let selected = name;
        let selectedLocale = translationLocale ?? canonicalLocale;

        if (!translationLocale && locale && locale !== canonicalLocale) {
            const prefix = `${name}.`;
            const candidates = [locale, locale.replaceAll('-', '_'), locale.replaceAll('_', '-')];
            let match = candidates.find(candidate => candidate === canonicalLocale || Object.hasOwn(routes, `${prefix}${candidate}`));

            if (!match && lang == null) {
                const availableLocales = Object.keys(routes)
                    .filter(candidate => candidate.startsWith(prefix))
                    .map(candidate => candidate.slice(prefix.length))
                    .filter(candidate => candidate !== '' && !candidate.includes('.'));

                if (canonicalLocale) {
                    availableLocales.unshift(canonicalLocale);
                }

                const fallback = localeMatcher(locale, availableLocales);
                match = availableLocales.includes(fallback) ? fallback : undefined;
            }

            if (match && match !== canonicalLocale) {
                selected = `${prefix}${match}`;
                selectedLocale = match;
            }
        }

        let resolved = resolveRouteParams(params, routes[selected], manifest?.defaults, selectedLocale, name, resolveKey);

        if (resolved.missing && selected !== name && canonicalLocale && lang == null) {
            selected = name;
            selectedLocale = canonicalLocale;
            resolved = resolveRouteParams(params, routes[selected], manifest?.defaults, selectedLocale, name, resolveKey);
        }

        if (resolved.missing) {
            throw new Error(`Missing localized route key for "${resolved.missing}" on "${name}" (${selectedLocale}).`);
        }

        return ziggy(selected, resolved.params, absolute, manifest);
    };
}

export const route = routeFactory();
