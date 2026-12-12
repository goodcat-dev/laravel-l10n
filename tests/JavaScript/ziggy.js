import assert from 'node:assert/strict';
import { route, routeFactory } from '../../resources/js/ziggy.js';

const definition = (uri) => ({
    uri,
    methods: ['GET', 'HEAD'],
});

const config = (canonical, localized = 'es/ejemplo/{id}') => ({
    url: 'https://example.com',
    port: null,
    defaults: {},
    routes: {
        example: definition(canonical),
        'example.es': definition(localized),
    },
});

Object.defineProperty(globalThis, 'document', {
    configurable: true,
    value: {
        documentElement: {
            lang: 'es',
        },
        getElementById: () => null,
    },
});

const strategies = [
    [config('example/{id}'), 'https://example.com/example/1', 'https://example.com/es/ejemplo/1'],
    [config('en/example/{id}'), 'https://example.com/en/example/1', 'https://example.com/es/ejemplo/1'],
    [config('example/{id}', 'ejemplo/{id}'), 'https://example.com/example/1', 'https://example.com/ejemplo/1'],
];

for (const [ziggy, canonical, localized] of strategies) {
    globalThis.Ziggy = ziggy;

    document.documentElement.lang = 'fr';
    assert.equal(route('example', { id: 1 }), canonical);

    document.documentElement.lang = 'es';
    assert.equal(route('example', { id: 1 }), localized);
}

const args = { id: 2, lang: 'es' };

route('example', args);

assert.deepEqual(args, { id: 2, lang: 'es' });
assert.equal(route().has('example.es'), true);

delete globalThis.Ziggy;

const explicit = config('example/{id}');

assert.equal(
    route('example', { id: 3, lang: 'es' }, true, explicit),
    'https://example.com/es/ejemplo/3',
);
assert.equal(route(undefined, undefined, true, explicit).has('example.es'), true);

const regional = {
    ...explicit,
    routes: {
        ...explicit.routes,
        'example.pt-BR': definition('pt-br/exemplo/{id}'),
        'example.pt_BR': definition('pt_br/exemplo/{id}'),
    },
};

document.documentElement.lang = 'pt-BR';

const hyphenated = {
    ...explicit,
    routes: { ...explicit.routes, 'example.pt-BR': definition('pt-br/exemplo/{id}') },
};
assert.equal(route('example', { id: 4, lang: 'pt_BR' }, false, hyphenated), '/pt-br/exemplo/4');
assert.equal(route('example', { id: 4, lang: 'pt_BR' }, false, regional), '/pt_br/exemplo/4');

assert.equal(
    route('example', { id: 4 }, true, regional),
    'https://example.com/pt-br/exemplo/4',
);

const normalizedRegional = {
    ...explicit,
    routes: {
        ...explicit.routes,
        'example.pt_BR': definition('pt_br/exemplo/{id}'),
    },
};

assert.equal(
    route('example', { id: 5 }, true, normalizedRegional),
    'https://example.com/pt_br/exemplo/5',
);

const portuguese = {
    ...explicit.routes,
    'example.pt_BR': definition('pt-br/exemplo/{id}'),
    'example.pt-PT': definition('pt-pt/exemplo/{id}'),
};
const withBaseLanguage = {
    ...explicit,
    routes: { ...portuguese, 'example.pt': definition('pt/exemplo/{id}') },
};

document.documentElement.lang = 'pt-AO';

assert.equal(route('example', 13, false, { ...explicit, routes: portuguese }), '/pt-br/exemplo/13');
assert.equal(route('example', 14, false, withBaseLanguage), '/pt/exemplo/14');
assert.equal(route('example', { id: 15, lang: 'pt-AO' }, false, withBaseLanguage), '/example/15');

delete globalThis.document;

assert.equal(route('example', 6, true, explicit), 'https://example.com/example/6');
assert.equal(
    route('example', { id: 7, lang: 'es' }, true, explicit),
    'https://example.com/es/ejemplo/7',
);

let currentLocale = 'es-MX';
const matchedCalls = [];
const localizedRoute = routeFactory({
    getLocale: () => currentLocale,
    matchLocale: (locale, availableLocales) => {
        matchedCalls.push([locale, availableLocales]);

        return locale.split('-')[0];
    },
});

assert.equal(localizedRoute('example', 8, false, explicit), '/es/ejemplo/8');
assert.equal(localizedRoute('example', { id: 9, lang: 'es-MX' }, false, explicit), '/example/9');

currentLocale = 'es';
assert.equal(localizedRoute('example', 10, false, explicit), '/es/ejemplo/10');
assert.deepEqual(matchedCalls, [['es-MX', ['es']]]);

const unavailable = routeFactory({ getLocale: () => 'fr', matchLocale: () => 'it' });
assert.equal(unavailable('example', 11, false, explicit), '/example/11');
const withoutFallback = routeFactory({ getLocale: () => 'es_MX', matchLocale: () => undefined });
assert.equal(withoutFallback('example', 16, false, explicit), '/example/16');

globalThis.Ziggy = explicit;
currentLocale = 'es-MX';
assert.equal(localizedRoute('example', 12, false), '/es/ejemplo/12');
delete globalThis.Ziggy;

const blogDefinition = uri => ({
    ...definition(uri),
    parameters: ['post'],
    bindings: { post: 'slug' },
});
const blog = {
    ...explicit,
    routes: {
        'blog.show': { ...blogDefinition('blog/{post}'), __l10n: { canonicalLocale: 'en' } },
        'blog.show.it': { ...blogDefinition('it/diario/{post}'), __l10n: { locale: 'it' } },
        'blog.show.en_GB': blogDefinition('en-gb/blog/{post}'),
    },
};
const post = { slug: { en: 'hello', it: 'ciao' } };
const untranslated = { slug: { en: 'hello' } };
const blogRoute = routeFactory({ getLocale: () => 'it_CH' });

const italianOnly = { ...blog, routes: { 'blog.show.it': blog.routes['blog.show.it'] } };
assert.equal(route('blog.show.it', { post }, false, italianOnly), '/it/diario/ciao');
assert.throws(() => blogRoute('blog.show.it', { post: untranslated }, false, blog), /Missing localized route key.*\(it\)/);

assert.equal(blogRoute('blog.show', { post }, false, blog), '/it/diario/ciao');
assert.equal(blogRoute('blog.show', [post, { _query: { page: 2 } }], false, blog), '/it/diario/ciao?page=2');
assert.equal(blogRoute('blog.show', post, false, blog), '/it/diario/ciao');
assert.equal(blogRoute('blog.show', { post: { slug: 'ready' } }, false, blog), '/it/diario/ready');
assert.equal(blogRoute('blog.show', { post, lang: 'en' }, false, blog), '/blog/hello');
assert.equal(blogRoute('blog.show', { post: untranslated }, false, blog), '/blog/hello');
assert.equal(blogRoute('blog.show', { post, lang: 'it_CH' }, false, blog), '/blog/hello');
assert.equal(route('blog.show', { post }, false, blog), '/blog/hello');
assert.throws(
    () => blogRoute('blog.show', { post: untranslated, lang: 'it' }, false, blog),
    /Missing localized route key for "post".*blog.show.*\(it\)/,
);
assert.throws(
    () => blogRoute('blog.show', { post: { slug: [] } }, false, blog),
    /Missing localized route key for "post".*blog.show.*\(en\)/,
);
assert.equal(routeFactory({ getLocale: () => 'en_US' })('blog.show', { post }, false, blog), '/blog/hello');
assert.deepEqual(post, { slug: { en: 'hello', it: 'ciao' } });

const withDefaults = {
    ...blog,
    defaults: { tenant: 'news' },
    routes: {
        ...blog.routes,
        'blog.show.it': {
            ...blogDefinition('{tenant}/it/diario/{post}'),
            parameters: ['tenant', 'post'],
        },
    },
};
assert.equal(blogRoute('blog.show', [post], false, withDefaults), '/news/it/diario/ciao');

const customKeyRoute = routeFactory({
    getLocale: () => 'it_CH',
    keyResolver: (value, { field, locale, parameter, route }) => {
        assert.deepEqual({ field, locale, parameter, route }, { field: 'slug', locale: 'it', parameter: 'post', route: 'blog.show' });
        return value.translations[locale]?.[field] ?? null;
    },
});
assert.equal(customKeyRoute('blog.show', { post: { translations: { it: { slug: 'salve' } } } }, false, blog), '/it/diario/salve');

globalThis.document = { getElementById: () => ({ textContent: JSON.stringify(blog) }) };
assert.equal(blogRoute('blog.show', { post }, false), '/it/diario/ciao');
delete globalThis.Ziggy;
delete globalThis.document;
