import { route, routeFactory, type WayfinderRouteMetadata } from '../../resources/js/wayfinder.ts';

type Arguments = {
    id?: number;
    lang?: string;
};

type Definition = {
    method: 'get';
    url: string;
};

const canonical = (args: Arguments = {}): Definition => ({
    method: 'get',
    url: `/example/${args.id ?? ''}`,
});

const es = (args: Arguments = {}): Definition => ({
    method: 'get',
    url: `/es/ejemplo/${args.id ?? ''}`,
});

const routes = { __canonical: canonical, es };

const help = {
    __canonical: (_options?: object): Definition => ({ method: 'get', url: '/help' }),
    en_GB: (_options?: object): Definition => ({ method: 'get', url: '/en_GB/help' }),
};
Object.defineProperty(help, '__l10n', {
    value: {
        name: 'help',
        locales: { __canonical: 'en', en_GB: 'en_GB' },
        bindings: {},
    } satisfies WayfinderRouteMetadata,
});

const expectUrl = (actual: Definition, expected: string): void => {
    if (actual.url !== expected) {
        throw new Error(`Expected ${expected}, received ${actual.url}`);
    }
};

Object.defineProperty(globalThis, 'document', {
    configurable: true,
    value: {
        documentElement: {
            lang: 'es',
        },
    },
});

document.documentElement.lang = 'es';

expectUrl(routeFactory({ getLocale: () => 'en' })(help), '/help');
expectUrl(routeFactory({ getLocale: () => 'en-US' })(help, {}), '/help');
expectUrl(route(help, { lang: 'en-GB' }), '/en_GB/help');

expectUrl(route(routes), '/es/ejemplo/');
expectUrl(route(routes, { id: 1 }), '/es/ejemplo/1');
expectUrl(route(routes, { id: 2, lang: 'es' }), '/es/ejemplo/2');
expectUrl(route(routes, { id: 3, lang: 'fr' }), '/example/3');

type PostArguments = number | [post: number] | { post: number };

const postId = (args: PostArguments): number =>
    typeof args === 'number' ? args : Array.isArray(args) ? args[0] : args.post;

const posts = {
    __canonical: (args: PostArguments): Definition => ({ method: 'get', url: `/posts/${postId(args)}` }),
    es: (args: PostArguments): Definition => ({ method: 'get', url: `/es/articulos/${postId(args)}` }),
};

expectUrl(route(posts, 1), '/es/articulos/1');
expectUrl(route(posts, [2]), '/es/articulos/2');
expectUrl(route(posts, { post: 3, lang: 'es' }), '/es/articulos/3');
expectUrl(route(posts, { post: 4, lang: 'fr' }), '/posts/4');

const tuple: [post: number] = [5];
expectUrl(route(posts, tuple), '/es/articulos/5');

if (tuple[0] !== 5) {
    throw new Error('The route helper mutated the caller tuple.');
}

const args = { id: 4, lang: 'es' };

route(routes, args);

if (args.lang !== 'es') {
    throw new Error('The route helper mutated the caller arguments.');
}

document.documentElement.lang = 'fr';

expectUrl(route(routes), '/example/');
expectUrl(route(routes, { id: 5 }), '/example/5');

const pt_BR = (args: Arguments = {}): Definition => ({
    method: 'get',
    url: `/pt/exemplo/${args.id ?? ''}`,
});

const zh_Hant_TW = (args: Arguments = {}): Definition => ({
    method: 'get',
    url: `/zh/example/${args.id ?? ''}`,
});

const regional = { __canonical: canonical, pt_BR, zh_Hant_TW };

document.documentElement.lang = 'pt-BR';

expectUrl(route(regional, { id: 6 }), '/pt/exemplo/6');
expectUrl(route(regional, { id: 7, lang: 'pt-BR' }), '/pt/exemplo/7');
expectUrl(route(regional, { id: 8, lang: 'pt_BR' }), '/pt/exemplo/8');

document.documentElement.lang = 'zh-Hant-TW';

expectUrl(route(regional, { id: 9 }), '/zh/example/9');

const pt_PT = (args: Arguments = {}): Definition => ({
    method: 'get',
    url: `/pt-pt/exemplo/${args.id ?? ''}`,
});
const pt = (args: Arguments = {}): Definition => ({
    method: 'get',
    url: `/pt/base/${args.id ?? ''}`,
});
const portuguese = { ...regional, pt_PT };

document.documentElement.lang = 'pt-AO';

expectUrl(route(portuguese, { id: 12 }), '/pt/exemplo/12');
expectUrl(route({ ...portuguese, pt }, { id: 13 }), '/pt/base/13');
expectUrl(route({ ...portuguese, pt }, { id: 14, lang: 'pt-AO' }), '/example/14');

Reflect.deleteProperty(globalThis, 'document');

expectUrl(route(regional, { id: 10, lang: 'pt-BR' }), '/pt/exemplo/10');
expectUrl(route(regional, { id: 11 }), '/example/11');
expectUrl(route(posts, 6), '/posts/6');
expectUrl(route(posts, [7]), '/posts/7');

let currentLocale = 'es-MX';
const matchedCalls: [string, readonly string[]][] = [];
const localizedRoute = routeFactory({
    getLocale: () => currentLocale,
    matchLocale: (locale, availableLocales) => {
        matchedCalls.push([locale, availableLocales]);

        return locale.split('-')[0];
    },
});

expectUrl(localizedRoute(posts, 8), '/es/articulos/8');
expectUrl(localizedRoute(posts, { post: 9, lang: 'es-MX' }), '/posts/9');

currentLocale = 'es';
expectUrl(localizedRoute(posts, 10), '/es/articulos/10');

if (JSON.stringify(matchedCalls) !== JSON.stringify([['es-MX', ['es']]])) {
    throw new Error('Expected the hook only for an implicit locale without an exact route.');
}

expectUrl(routeFactory({ getLocale: () => 'fr', matchLocale: () => 'it' })(posts, 11), '/posts/11');
expectUrl(routeFactory({ getLocale: () => 'es_MX', matchLocale: () => undefined })(posts, 12), '/posts/12');

type ArticleArgs = { post: string | { slug: string } };
const articles = {
    __canonical: ({ post }: ArticleArgs): Definition => ({ method: 'get', url: `/blog/${post}` }),
    it: ({ post }: ArticleArgs): Definition => ({ method: 'get', url: `/it/diario/${post}` }),
};
Object.defineProperty(articles, '__l10n', {
    value: {
        name: 'blog.show',
        locales: { __canonical: 'en', it: 'it' },
        bindings: { post: 'slug' },
    } satisfies WayfinderRouteMetadata,
});
const articleRoute = routeFactory({ getLocale: () => 'it_CH' });
const post = { slug: { en: 'hello', it: 'ciao' } };
const untranslatedPost = { slug: { en: 'hello' } };

expectUrl(articleRoute(articles, { post }), '/it/diario/ciao');
expectUrl(articleRoute(articles, { post, lang: 'en' }), '/blog/hello');
expectUrl(articleRoute(articles, { post: untranslatedPost }), '/blog/hello');
expectUrl(articleRoute(articles, { post, lang: 'it_CH' }), '/blog/hello');

try {
    articleRoute(articles, { post: untranslatedPost, lang: 'it' });
    throw new Error('Expected the explicitly selected route to require a translated slug.');
} catch (error) {
    if (!(error instanceof Error) || !error.message.includes('Missing localized route key for "post"')) {
        throw error;
    }
}

const customKeyRoute = routeFactory({
    keyResolver: (value, { field, locale }) => {
        const keys = value as { translations: Record<string, Record<string, string>> };

        return keys.translations[locale]?.[field] ?? null;
    },
});

expectUrl(customKeyRoute(articles, { post: { translations: { it: { slug: 'salve' } } }, lang: 'it' }), '/it/diario/salve');

type QueryOptions = {
    query?: Record<string, string>;
    mergeQuery?: Record<string, string>;
};

const queryString = (options?: QueryOptions): string => {
    const query = new URLSearchParams(options?.query ?? options?.mergeQuery).toString();

    return query ? `?${query}` : '';
};

const searchablePosts = {
    __canonical: (args: PostArguments, options?: QueryOptions): Definition => ({
        method: 'get',
        url: `/posts/${postId(args)}${queryString(options)}`,
    }),
    es: (args: PostArguments, options?: QueryOptions): Definition => ({
        method: 'get',
        url: `/es/articulos/${postId(args)}${queryString(options)}`,
    }),
};

const queryOptions = { query: { page: '2' } };

expectUrl(route(searchablePosts, 1, queryOptions), '/posts/1?page=2');
expectUrl(route(searchablePosts, [2], queryOptions), '/posts/2?page=2');
expectUrl(route(searchablePosts, { post: 3, lang: 'es' }, queryOptions), '/es/articulos/3?page=2');
expectUrl(route(searchablePosts, { post: 4, lang: 'fr' }, queryOptions), '/posts/4?page=2');
expectUrl(route(searchablePosts, { post: 5 }, { mergeQuery: { filter: 'active' } }), '/posts/5?filter=active');

const index = {
    __canonical: (options?: QueryOptions): Definition => ({ method: 'get', url: `/posts${queryString(options)}` }),
    es: (options?: QueryOptions): Definition => ({ method: 'get', url: `/es/articulos${queryString(options)}` }),
};

expectUrl(route(index), '/posts');
expectUrl(route(index, undefined), '/posts');
expectUrl(route(index, queryOptions), '/posts?page=2');
expectUrl(route(index, { lang: 'es', ...queryOptions }), '/es/articulos?page=2');
expectUrl(route(index, { lang: 'es' }), '/es/articulos');

const optionalPost = {
    __canonical: (args?: PostArguments, options?: QueryOptions): Definition => ({
        method: 'get',
        url: `/posts/${args === undefined ? '' : postId(args)}${queryString(options)}`,
    }),
};

expectUrl(route(optionalPost), '/posts/');
expectUrl(route(optionalPost, undefined, queryOptions), '/posts/?page=2');
expectUrl(route(optionalPost, { post: 1, lang: 'fr' }, queryOptions), '/posts/1?page=2');

Object.defineProperty(globalThis, 'document', {
    configurable: true,
    value: { documentElement: { lang: 'es' } },
});

expectUrl(route(searchablePosts, 6, queryOptions), '/es/articulos/6?page=2');
expectUrl(route(index, queryOptions), '/es/articulos?page=2');

Reflect.deleteProperty(globalThis, 'document');

const forwardedArgs: unknown[][] = [];
const capture = {
    __canonical: (...args: [options?: QueryOptions]): Definition => {
        forwardedArgs.push(args);

        return { method: 'get', url: '/capture' };
    },
};

route(capture);
route(capture, undefined);
route(capture, queryOptions);
const localizedOptions = { lang: 'fr', ...queryOptions };
route(capture, localizedOptions);

if (forwardedArgs[0].length !== 0 || forwardedArgs[1].length !== 1 || forwardedArgs[2][0] !== queryOptions) {
    throw new Error('The route helper did not preserve the forwarded arguments.');
}

if ('lang' in (forwardedArgs[3][0] as object) || localizedOptions.lang !== 'fr'
    || (forwardedArgs[3][0] as QueryOptions).query !== queryOptions.query) {
    throw new Error('The route helper did not remove lang from a copy of the options.');
}

function checkInvalidArguments(): void {
    // @ts-expect-error The generated route requires a post argument.
    route(posts);
    // @ts-expect-error An explicit undefined cannot replace a required argument.
    route(posts, undefined);
    // @ts-expect-error Query options do not make the post argument optional.
    route(searchablePosts, undefined, queryOptions);
    // @ts-expect-error An explicit locale does not replace the post argument.
    route(searchablePosts, { lang: 'es' }, queryOptions);
    // @ts-expect-error Query options must retain their generated type.
    route(searchablePosts, 1, { invalid: true });
    // @ts-expect-error Parameterless routes accept options as their first argument only.
    route(index, {}, queryOptions);
}
