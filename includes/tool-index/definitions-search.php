<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Search\\Search' => array(
        'description' => 'Searches published content by keyword: posts of every public type by default, terms with `type: "term"`. Never returns drafts, pending, private or scheduled posts, or media, so an empty result does not mean the item is missing; for those use wp_list_posts / wp_list_pages with `search` and `status: "any"`, or wp_list_media with `search`. Returns { results: [{ id, title, url, type, subtype, snippet (only with `snippet: true`) }], total, total_pages, page, per_page, query }.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'query' => array(
                    'type' => 'string',
                    'description' => 'The search query string.',
                ),
                'type' => array(
                    'type' => 'string',
                    'description' => 'Object type to search. Omitted means "post" (every public post type); pass "term" for categories, tags and other taxonomies.',
                    'enum' => array(
                        'post',
                        'term',
                        'post-format',
                    ),
                ),
                'subtype' => array(
                    'type' => 'string',
                    'description' => 'Limit results to a specific subtype (e.g. post, page, category, post_tag, or any custom post type/taxonomy slug).',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of results per page (1-100).',
                    'default' => 10,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number for pagination.',
                    'default' => 1,
                ),
                'snippet' => array(
                    'type' => 'boolean',
                    'description' => 'When true, include a `snippet` field on each POST result: a plain-text excerpt (HTML, shortcodes, and block markup stripped) windowed around the first match of the query, so you can judge relevance without a follow-up wp_get_post. Non-post results (terms) never carry a snippet. Default false (response is unchanged when omitted).',
                    'default' => false,
                ),
                'snippet_length' => array(
                    'type' => 'integer',
                    'description' => 'Maximum snippet length in characters (20-1000, default 200). Only used when snippet is true.',
                    'default' => 200,
                    'minimum' => 20,
                    'maximum' => 1000,
                ),
            ),
            'required' => array(
                'query',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Search\\Find_In_Site' => array(
        'description' => 'Finds where text appears across the site without returning content: posts of every type and status (title, excerpt, content; templates, template parts, global styles, navigation and forms included; revisions flagged), their custom fields (page-builder data included) and term names and descriptions. Only what you can edit is searched. Read only, never paused for approval. Required: `queries` (1-10 strings, up to 500 bytes each). Optional: `sources` (posts, post_meta, terms; default all), `post_types` (limit posts and custom fields to these types; default every type but attachment), `include_revisions` (default true), `regex`, `case_sensitive` (default true), `snippets` (default false), `context` (0-200 bytes, default 60), `cursor`. A literal query is also found as JSON stores it (`\\/`, `\\u00e9`), as block settings store it (`\\u0026` for &) and with & < > as HTML entities; `form` says which. Serialized and JSON values are searched string by string and `path` names the string. Returns { queries, counts, counts_exact, locations: [{ query (0-based index into `queries`: 0 is the first), source (post, post_meta, term), post_id, post_type, status, field or meta_key and meta_id, revision?, autosave?, parent?, builder?, term_id, taxonomy, path?, form, count, incomplete?, snippet? }], complete, next_cursor?, not_searched }. A scan stops after 5 seconds or when the reply is full: `complete` false, send `next_cursor` back with the same arguments to continue. `counts` are for this reply only. `count` is null with a reason when a string could not be searched, and then `counts_exact` is false for that query: `counts` adds up only the locations with a number, so a 0 is a verified zero only with `counts_exact` true on every page. Not searched: options, widgets, users, comments, term meta, other tables, anything under a secret-named key; `not_searched` lists them all. To count or locate in posts you already know, use wp_find_in_post.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'queries' => array(
                    'type' => 'array',
                    'description' => 'The texts (or, with regex, pattern bodies) to find (1-10, each up to 500 bytes).',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'minItems' => 1,
                    'maxItems' => 10,
                ),
                'sources' => array(
                    'type' => 'array',
                    'description' => 'Where to search. Default all three.',
                    'items' => array(
                        'type' => 'string',
                        'enum' => array(
                            'posts',
                            'post_meta',
                            'terms',
                        ),
                    ),
                    'minItems' => 1,
                ),
                'post_types' => array(
                    'type' => 'array',
                    'description' => 'Search only posts of these types (slugs, e.g. page or product), and only their custom fields. A revision counts as its parent\'s type. Default every type but attachment.',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'minItems' => 1,
                ),
                'include_revisions' => array(
                    'type' => 'boolean',
                    'description' => 'Search revisions and autosaves too (flagged `revision`). Default true.',
                    'default' => true,
                ),
                'regex' => array(
                    'type' => 'boolean',
                    'description' => 'Treat each query as a PCRE pattern body (no delimiters), with wp_replace_in_post\'s limits; strings over 20 KB are not searched. Much slower: every row is read. Default false.',
                    'default' => false,
                ),
                'case_sensitive' => array(
                    'type' => 'boolean',
                    'description' => 'Match letter case exactly. Default true.',
                    'default' => true,
                ),
                'snippets' => array(
                    'type' => 'boolean',
                    'description' => 'Add the text around the first match of each location, secrets masked. Default false.',
                    'default' => false,
                ),
                'context' => array(
                    'type' => 'integer',
                    'description' => 'Bytes of text each side of a snippet (0-200). Default 60.',
                    'minimum' => 0,
                    'maximum' => 200,
                    'default' => 60,
                ),
                'cursor' => array(
                    'type' => 'string',
                    'description' => 'The next_cursor of the previous reply, to continue the same search.',
                ),
            ),
            'required' => array(
                'queries',
            ),
        ),
    ),
);
