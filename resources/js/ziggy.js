import { route as ziggy } from '../../vendor/tightenco/ziggy';

function defaultMatchLocale(locale, availableLocales) {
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

export function useRoute({
    getLocale = () => globalThis.document?.documentElement.lang,
    matchLocale = defaultMatchLocale,
} = {}) {
    return function (name, params, absolute = true, config) {
        if (name === undefined) {
            return ziggy(name, params, absolute, config);
        }

        let lang;

        if (params && typeof params === 'object' && !Array.isArray(params) && 'lang' in params) {
            ({ lang, ...params } = params);
        }

        const locale = lang ?? getLocale();

        if (locale) {
            const router = ziggy(undefined, undefined, absolute, config);
            let localized = [`${name}.${locale}`, `${name}.${locale.replaceAll('-', '_')}`]
                .find(candidate => router.has(candidate));

            if (!localized && lang == null) {
                const routes = (config ?? (typeof Ziggy === 'undefined' ? globalThis.Ziggy : Ziggy))?.routes ?? {};
                const prefix = `${name}.`;
                const availableLocales = Object.keys(routes)
                    .filter(candidate => candidate.startsWith(prefix))
                    .map(candidate => candidate.slice(prefix.length))
                    .filter(candidate => candidate !== '' && !candidate.includes('.'));
                const match = matchLocale(locale, availableLocales);

                if (match != null && availableLocales.includes(match)) {
                    localized = `${prefix}${match}`;
                }
            }

            name = localized ?? name;
        }

        return ziggy(name, params, absolute, config);
    };
}

export const route = useRoute();
