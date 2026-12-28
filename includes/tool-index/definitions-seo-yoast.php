<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\SEO\\Yoast_Get_Head' => array(
        'description' => 'Gets the rendered Yoast SEO head HTML and JSON-LD for a URL on this site. Pass the exact permalink: the home page needs its trailing slash, and the query string is ignored (`?p=123` returns the home page). On a local or staging site use wp_yoast_get_post_seo with the post ID instead: Yoast builds no URL index there, so this tool usually fails. It also fails for other hosts and for pages Yoast has not indexed; the error says which. Returns { html, json, status }.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'url' => array(
                    'type' => 'string',
                    'description' => 'The URL to get SEO head data for.',
                ),
            ),
            'required' => array(
                'url',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Yoast_Get_Post_Seo' => array(
        'description' => 'Gets Yoast SEO data for one post or page by ID; works on every site, including local and staging. `yoast_head_json` is what search engines get: it shows Yoast\'s generated title when no SEO title is set, and has no focus keyphrase or cornerstone flag. For what is actually saved, read `stored_meta`: { seo_title, meta_description, focus_keyword, is_cornerstone }, where `""` means not set and is_cornerstone `"1"` means cornerstone; it is present only if you can edit the post. `post_type` is the REST base (`pages` for a page); omit it to use the post\'s own type. Post types outside the REST API (e.g. tribe_events) return `yoast_meta_fallback` instead: the saved values, unset ones omitted.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post or page.',
                ),
                'post_type' => array(
                    'type' => 'string',
                    'description' => 'The REST API base for the post type (e.g. posts, pages); a post_type slug is also accepted. Omit it to use the post\'s own type.',
                    'default' => 'posts',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Yoast_Update_Post_Seo' => array(
        'description' => 'Updates Yoast SEO metadata on a post or page by writing to the Yoast postmeta keys directly. Fields: seo_title, meta_description, focus_keyword, is_cornerstone, og_title, og_description, og_image, twitter_title, twitter_description, twitter_image, noindex ("0"=default/"1"=noindex/"2"=index), nofollow ("0"/"1"), advanced_robots (csv of noimageindex,noarchive,nosnippet), canonical (URL), primary_term + taxonomy, breadcrumb_title, schema_page_type, schema_article_type. Returns { post_id, updated_fields, fields }: `fields` is the stored value of every field sent, read back after the write (is_cornerstone as a boolean), so a value re-sent unchanged, which updated_fields leaves out, is confirmed too.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post or page.',
                ),
                'seo_title' => array(
                    'type' => 'string',
                    'description' => 'The SEO title (_yoast_wpseo_title).',
                ),
                'meta_description' => array(
                    'type' => 'string',
                    'description' => 'The meta description (_yoast_wpseo_metadesc).',
                ),
                'focus_keyword' => array(
                    'type' => 'string',
                    'description' => 'The focus keyword (_yoast_wpseo_focuskw).',
                ),
                'is_cornerstone' => array(
                    'type' => 'boolean',
                    'description' => 'Whether this is cornerstone content (_yoast_wpseo_is_cornerstone).',
                ),
                'og_title' => array(
                    'type' => 'string',
                    'description' => 'The Open Graph title (_yoast_wpseo_opengraph-title).',
                ),
                'og_description' => array(
                    'type' => 'string',
                    'description' => 'The Open Graph description (_yoast_wpseo_opengraph-description).',
                ),
                'twitter_title' => array(
                    'type' => 'string',
                    'description' => 'The Twitter card title (_yoast_wpseo_twitter-title).',
                ),
                'twitter_description' => array(
                    'type' => 'string',
                    'description' => 'The Twitter card description (_yoast_wpseo_twitter-description).',
                ),
                'og_image' => array(
                    'type' => 'string',
                    'description' => 'The Open Graph image URL (_yoast_wpseo_opengraph-image). Also sets Yoast\'s image id to the Media Library image the URL is the file or a resized copy of, or removes it; "" clears the image.',
                ),
                'twitter_image' => array(
                    'type' => 'string',
                    'description' => 'The Twitter card image URL (_yoast_wpseo_twitter-image). Also sets Yoast\'s image id to the Media Library image the URL is the file or a resized copy of, or removes it; "" clears the image.',
                ),
                'noindex' => array(
                    'type' => 'string',
                    'enum' => array(
                        '0',
                        '1',
                        '2',
                    ),
                    'description' => 'Robots noindex (_yoast_wpseo_meta-robots-noindex). Tri-state: "0"=default, "1"=noindex, "2"=index. NOT a boolean.',
                ),
                'nofollow' => array(
                    'type' => 'string',
                    'enum' => array(
                        '0',
                        '1',
                    ),
                    'description' => 'Robots nofollow (_yoast_wpseo_meta-robots-nofollow). "0"=default, "1"=nofollow.',
                ),
                'advanced_robots' => array(
                    'type' => 'string',
                    'description' => 'Advanced robots directives (_yoast_wpseo_meta-robots-adv), comma-separated. Allowed tokens: noimageindex, noarchive, nosnippet.',
                ),
                'canonical' => array(
                    'type' => 'string',
                    'description' => 'The canonical URL (_yoast_wpseo_canonical).',
                ),
                'primary_term' => array(
                    'type' => 'integer',
                    'description' => 'The primary term ID (_yoast_wpseo_primary_{taxonomy}). Requires taxonomy.',
                ),
                'taxonomy' => array(
                    'type' => 'string',
                    'description' => 'The taxonomy slug for primary_term (e.g. category). Required when primary_term is set.',
                ),
                'breadcrumb_title' => array(
                    'type' => 'string',
                    'description' => 'The breadcrumb title (_yoast_wpseo_bctitle).',
                ),
                'schema_page_type' => array(
                    'type' => 'string',
                    'description' => 'The schema page type (_yoast_wpseo_schema_page_type), e.g. WebPage, AboutPage.',
                ),
                'schema_article_type' => array(
                    'type' => 'string',
                    'description' => 'The schema article type (_yoast_wpseo_schema_article_type), e.g. Article, NewsArticle.',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Yoast_Get_Term_Seo' => array(
        'description' => 'Gets the Yoast SEO values of a category, tag or other term: SEO title, meta description, focus keyphrase, cornerstone, noindex, canonical, breadcrumb title and the Open Graph / X card fields. Yoast stores term SEO in its own settings, not in term meta, so wp_get_term_meta does not show these. Returns { term_id, taxonomy, fields, can_edit_advanced } — can_edit_advanced says whether the current user may change noindex, canonical and breadcrumb_title. Requires permission to edit the term.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'term_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the category, tag or other term.',
                ),
            ),
            'required' => array(
                'term_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Yoast_Update_Term_Seo' => array(
        'description' => 'Updates the Yoast SEO values of a category, tag or other term — the fields of Yoast\'s SEO box on the term edit screen. Pass term_id and only the fields to change; the others keep their value, "" clears a text field. Use this, not wp_update_term_meta: Yoast keeps term SEO in its own settings and never reads _yoast_wpseo_* term meta. Requires permission to edit the term; noindex, canonical and breadcrumb_title also need Yoast\'s advanced-settings permission (Editors and Administrators by default). A refused field changes nothing. Returns { updated_fields, stored_differently, fields } — updated_fields lists the fields whose stored value changed (a value sent again is left out), stored_differently the fields Yoast\'s sanitiser changed or dropped.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'term_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the category, tag or other term.',
                ),
                'seo_title' => array(
                    'type' => 'string',
                    'description' => 'SEO title. Yoast variables such as %%term_title%% and %%sep%% are kept.',
                ),
                'meta_description' => array(
                    'type' => 'string',
                    'description' => 'Meta description.',
                ),
                'focus_keyword' => array(
                    'type' => 'string',
                    'description' => 'Focus keyphrase.',
                ),
                'is_cornerstone' => array(
                    'type' => 'boolean',
                    'description' => 'Cornerstone content.',
                ),
                'noindex' => array(
                    'type' => 'string',
                    'enum' => array(
                        'default',
                        'index',
                        'noindex',
                    ),
                    'description' => 'Search engine visibility: "default" follows the taxonomy setting, "index" or "noindex" overrides it. Advanced field.',
                ),
                'canonical' => array(
                    'type' => 'string',
                    'description' => 'Canonical URL, "" to clear. Advanced field.',
                ),
                'breadcrumb_title' => array(
                    'type' => 'string',
                    'description' => 'Breadcrumb title. Advanced field.',
                ),
                'og_title' => array(
                    'type' => 'string',
                    'description' => 'Open Graph (Facebook) title.',
                ),
                'og_description' => array(
                    'type' => 'string',
                    'description' => 'Open Graph (Facebook) description.',
                ),
                'og_image' => array(
                    'type' => 'string',
                    'description' => 'Open Graph image URL, "" to clear.',
                ),
                'twitter_title' => array(
                    'type' => 'string',
                    'description' => 'X (Twitter) card title.',
                ),
                'twitter_description' => array(
                    'type' => 'string',
                    'description' => 'X (Twitter) card description.',
                ),
                'twitter_image' => array(
                    'type' => 'string',
                    'description' => 'X (Twitter) card image URL, "" to clear.',
                ),
            ),
            'required' => array(
                'term_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Yoast_Get_Settings' => array(
        'description' => 'Gets Yoast SEO\'s site-wide title and social settings: the title separator (with every separator Yoast offers), the SEO title, meta description, social title, social description and social image templates for each content type, and the default social image used when a page has none. Content types are named post_type:<name>, archive:<post type> (a custom post type\'s archive), taxonomy:<name>, home (used only while the homepage shows the latest posts; a static homepage uses its page\'s own SEO), author_archive, date_archive, search and 404; a field Yoast does not have for a type is left out. Templates keep Yoast\'s variables such as %%title%% and %%sep%%. Returns { separator: { key, character, options }, templates: [ { content_type, title, description, social_title, social_description, social_image: { id, url }, noindex } ], default_social_image: { id, url }, noindex_author_archive, noindex_date_archive, locked } — noindex is true while Yoast keeps that content type out of search results and its sitemap (Yoast\'s "Show in search results" off; only post types, their archives, taxonomies and the author and date archives have it), and noindex_author_archive and noindex_date_archive repeat it for the author and date archives (Yoast\'s default: date archives true, author archives false); locked lists settings a network administrator locked for this site. Change them with wp_yoast_update_settings. Requires Yoast\'s wpseo_manage_options capability (administrators and SEO managers).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Yoast_Get_Llms_Txt' => array(
        'description' => 'Gets Yoast SEO\'s llms.txt settings: whether Yoast writes the file (off by default), whether Yoast picks the pages it lists or the site owner does, and the pages picked. Returns { enabled, selection_mode, pages, other_page_ids, other_page_ids_limit, file, notices }. selection_mode is auto (Yoast lists cornerstone and recently changed pages) or manual (only the selected pages). pages lists each selected page as { argument, id, title, url }, in the file\'s order (title and url empty when your account cannot read the page), with a problem when Yoast does not list it (deleted, unpublished, password protected or noindex); argument is the setting that selects it: about_us_page_id, contact_page_id, terms_page_id, privacy_policy_page_id, shop_page_id or other_page_ids. file is { url, status, message }: status is written, not_written (message says why, e.g. a hand-made llms.txt Yoast does not overwrite), pending, off or left_behind. notices names settings that leave the selection without effect. The selection covers pages only: Yoast always picks the posts, other post types and terms of the file itself and has no list of excluded items; an item set to noindex is left out. Not available on a multisite network, where Yoast has no llms.txt. Requires Yoast\'s wpseo_manage_options capability (administrators and SEO managers).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Yoast_Update_Llms_Txt' => array(
        'description' => 'Updates Yoast SEO\'s llms.txt settings, as Yoast\'s Settings screen does; Yoast then writes the file again at once. Send only what changes. enabled switches the file on (Yoast\'s default is off) or off, which deletes it. selection_mode is auto (Yoast lists cornerstone and recently changed pages) or manual (only the selected pages). about_us_page_id, contact_page_id, terms_page_id, privacy_policy_page_id and shop_page_id each select one page, 0 clears it; other_page_ids is the whole list of other pages, so send every page to keep; [] clears it. Selected pages are used only in manual mode. Only published pages can be selected: one that is missing, unpublished, password protected or noindex, an ID of another post type, or a page selected twice is refused, and nothing is changed. The selection covers pages only: Yoast always picks the posts, other post types and terms of the file itself and has no list of excluded items; set an item to noindex to leave it out. Returns { updated, changed_fields, unchanged_fields, not_saved, removed_pages, settings }: updated is false when nothing changed; not_saved lists settings that do not hold the value sent after the save; removed_pages lists pages selected earlier that Yoast can no longer list, taken out in manual mode; settings is what is stored now, and its file.status says whether Yoast wrote the file: not_written means the settings are stored but the public file is unchanged, and file.message says why. Not available on a multisite network, where Yoast has no llms.txt. Requires Yoast\'s wpseo_manage_options capability (administrators and SEO managers).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'enabled' => array(
                    'type' => 'boolean',
                    'description' => 'true has Yoast write llms.txt and keep it up to date; false deletes the file Yoast wrote.',
                ),
                'selection_mode' => array(
                    'type' => 'string',
                    'enum' => array(
                        'auto',
                        'manual',
                    ),
                    'description' => 'auto: Yoast picks the pages. manual: only the selected pages are listed.',
                ),
                'about_us_page_id' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'ID of the published page listed as the About us page; 0 clears it.',
                ),
                'contact_page_id' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'ID of the published page listed as the Contact page; 0 clears it.',
                ),
                'terms_page_id' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'ID of the published page listed as the Terms page; 0 clears it.',
                ),
                'privacy_policy_page_id' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'ID of the published page listed as the Privacy policy page; 0 clears it.',
                ),
                'shop_page_id' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'ID of the published page listed as the Shop page; 0 clears it.',
                ),
                'other_page_ids' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                        'minimum' => 1,
                    ),
                    'description' => 'IDs of the other published pages to list, in the file\'s order. Replaces the whole list; [] clears it. Yoast stores at most 100.',
                ),
            ),
        ),
    ),
);
