<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Translations\\List_Languages' => array(
        'description' => 'Lists the languages this site\'s multilingual plugin (WPML or Polylang) has set up, the default first, and the post types it translates. Use the codes as `lang` on wp_create_post, wp_create_page, wp_create_cpt_item and their update tools, and on wp_list_posts, wp_list_pages, wp_list_cpt_items and wp_search_posts. Returns { plugin, version, default_language, languages: [{ code, name, locale, default }], translated_post_types }.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Translations\\Get_Translations' => array(
        'description' => 'Gets a post\'s language and its translation group in the site\'s multilingual plugin (WPML or Polylang): every translation with its ID, title and status, and the site languages that have no translation yet. Works for posts, pages and translated custom post types. Required: `post_id`. Returns { post_id, post_type, language, translations: [{ lang, id, title, status }], missing_languages }. Translations this account cannot read are left out.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'ID of the post, page or custom post type item.',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Translations\\Link_Translations' => array(
        'description' => 'Links existing posts as translations of each other in the site\'s multilingual plugin (WPML or Polylang). Required: `translations`, the whole group as { language code: post ID }, e.g. { "en": 12, "de": 48 }. Each post takes the language it is listed under; all must be of one post type that the plugin translates, and this account must be able to edit each. A post that was linked with one of them and is not listed is unlinked and named in `unlinked`; if the plugin keeps it in the group, the call is an error naming it. To create a new translation, use wp_create_post (or wp_create_page, wp_create_cpt_item) with `lang` and `translation_of` instead. Returns { post_type (or taxonomy), translations, unlinked, changed }; changed is false when they were already linked exactly so.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'translations' => array(
                    'type' => 'object',
                    'description' => 'The whole translation group as { language code: post ID }, e.g. { "en": 12, "de": 48 }. Codes are those wp_list_languages returns.',
                ),
            ),
            'required' => array(
                'translations',
            ),
        ),
    ),
);
