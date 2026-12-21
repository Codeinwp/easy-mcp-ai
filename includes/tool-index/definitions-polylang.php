<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Polylang\\Get_Settings' => array(
        'description' => 'Reads Polylang\'s set-up: its languages (the default first; each with code, name, locale, rtl, flag_code, default, order, and how many of its published posts and of its terms are in it), its settings and how much content has no language yet. Returns { version, default_language (null while there is no language), languages, settings: { force_lang (1: a /code/ directory in the URL, 2: a subdomain, 3: a domain per language, 0: from the content), hide_default, rewrite, redirect_lang, browser, media_support, post_types, taxonomies (the custom ones translated; posts, pages, categories and tags always are), sync, domains }, without_language: { posts, terms } }. Requires Polylang 3.7 or later.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Polylang\\Set_Missing_Languages' => array(
        'description' => 'Gives a Polylang language to the posts and terms of translated types that have none, such as content saved before the first language was added. Optional: `lang` (default: the default language), `content` (posts, terms or both; default both), `dry_run` (default true: only counts), `limit` (1-500, default 500 items per call; `more` is true while an item past this batch is left). An item this account may not edit is skipped (the first 100 listed) and not counted toward the limit; a call looks at 2,000 items of a type at most, and `stopped_at_limit` says it stopped there: a call that sets nothing then looks at the same items again. Returns { lang, dry_run, posts: { found, set }, terms: { found, set }, failed: [{ type, id }], skipped: [{ type, id }], skipped_count, more, stopped_at_limit, changed }; failed lists what Polylang did not read back in the language; one still without a language is tried again by the next call.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'lang' => array(
                    'type' => 'string',
                    'description' => 'Code of the language to give; default the default language.',
                ),
                'content' => array(
                    'type' => 'string',
                    'enum' => array(
                        'both',
                        'posts',
                        'terms',
                    ),
                    'description' => 'What to give a language to. Default both.',
                ),
                'dry_run' => array(
                    'type' => 'boolean',
                    'description' => 'Default true: count what has no language and change nothing. false to set it.',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 500,
                    'description' => 'Most items to give a language to in this call. Default 500.',
                ),
            ),
        ),
    ),
);
