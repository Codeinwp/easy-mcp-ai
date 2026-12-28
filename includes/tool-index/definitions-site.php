<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Site\\Get_Site_Settings' => array(
        'description' => 'Retrieves the current WordPress site settings. Returns { title, description, url, email (admin email), timezone, date_format, time_format, start_of_week, language, use_smilies, default_category, default_post_format, posts_per_page, show_on_front, page_on_front, page_for_posts, default_ping_status, default_comment_status, site_logo, site_icon, page_for_privacy_policy, permalink_structure, category_base, tag_base } (page_for_privacy_policy: the Settings > Privacy page ID, 0 for none; the last three as WordPress reads them: "" for Plain permalinks and for the default bases). Requires `manage_options` capability (administrators only).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Site\\Update_Site_Settings' => array(
        'description' => 'Updates WordPress site settings; only the fields sent change. Each field\'s description gives its rules, and a value WordPress would not store (an unknown timezone, a language not installed, a homepage or posts page that is not published, an image you cannot read) is refused and nothing is changed. To make a page the homepage, send `show_on_front: "page"` with `page_on_front`; `page_for_privacy_policy` sets the Settings > Privacy page. Permalinks (`permalink_structure`, `category_base`, `tag_base`) are saved as Settings > Permalinks saves them: the rewrite rules are rebuilt, WordPress writes its .htaccess or web.config rules where it can, and the newest published post\'s new URL is requested; when it answers 404 the previous permalinks are put back, nothing is changed and the error says what the server lacks. Sending the current permalink_structure again only rebuilds the rules. Plain permalinks (an empty structure) are refused. Any other key is refused and nothing is changed: admin email and site URL are not editable here (wp-admin > Settings). Requires `manage_options`. Changes take effect immediately; a new language applies from the next request. Returns { updated, changed_fields, unchanged_fields, title, description, show_on_front, page_on_front, page_for_posts, language, site_icon, site_icon_url, site_logo, page_for_privacy_policy, privacy_policy_url, notice, permalinks }, the last eight only when sent (permalinks: the three values as WordPress reads them, server_rules written/unchanged/not_written/not_needed, server_rules_to_add when not written, and check {result passed/failed/unknown/not_run, url, status}). `updated` is true when at least one setting changed its stored value (for site_icon and site_logo, the attachment WordPress reads to show it), and false, with `changed_fields` empty, when every setting sent already had that value.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'title' => array(
                    'type' => 'string',
                    'description' => 'The site title.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'The site tagline/description.',
                ),
                'timezone' => array(
                    'type' => 'string',
                    'description' => 'The site timezone string (e.g. America/New_York, Europe/London). A timezone WordPress does not know (offsets like "UTC+2" included) is refused and nothing is changed.',
                ),
                'timezone_string' => array(
                    'type' => 'string',
                    'description' => 'Deprecated alias for `timezone`; accepted for backward compatibility.',
                ),
                'date_format' => array(
                    'type' => 'string',
                    'description' => 'The date format string (e.g. F j, Y).',
                ),
                'time_format' => array(
                    'type' => 'string',
                    'description' => 'The time format string (e.g. g:i a).',
                ),
                'posts_per_page' => array(
                    'type' => 'integer',
                    'description' => 'The number of posts to show per page. -1 shows every post (WordPress keeps -1; any other negative number is stored as its absolute value, as before).',
                ),
                'language' => array(
                    'type' => 'string',
                    'description' => 'Site language: a locale installed on this site (e.g. "de_DE", "fr_FR"), or "en_US" / "" for English. A locale that is not installed is refused and nothing is changed; installing a language is not done here.',
                ),
                'show_on_front' => array(
                    'type' => 'string',
                    'enum' => array(
                        'posts',
                        'page',
                    ),
                    'description' => 'What the homepage shows: "posts" (the latest posts) or "page" (the static page in page_on_front).',
                ),
                'page_on_front' => array(
                    'type' => 'integer',
                    'description' => 'ID of a published page to use as the homepage; 0 clears it. Needs show_on_front "page" (a page ID while the homepage shows posts is refused) and a page other than page_for_posts.',
                ),
                'page_for_posts' => array(
                    'type' => 'integer',
                    'description' => 'ID of a published page that lists the latest posts; 0 clears it. Needs show_on_front "page".',
                ),
                'page_for_privacy_policy' => array(
                    'type' => 'integer',
                    'description' => 'ID of the page to use as the privacy policy page (Settings > Privacy); 0 clears it. A published or draft page, as Settings > Privacy offers; WordPress links a draft only once it is published. Needs `manage_privacy_options`, which a network gives only to super admins.',
                ),
                'site_icon' => array(
                    'type' => 'integer',
                    'description' => 'Attachment ID of an image in the media library (wp_list_media) to use as the site icon (browser tab and app icon; WordPress asks for a square image of at least 512 by 512 pixels); 0 removes it. An ID that is not an image you can read is refused.',
                ),
                'site_logo' => array(
                    'type' => 'integer',
                    'description' => 'Attachment ID of an image in the media library to use as the site logo; 0 removes it. Refused on a classic theme that does not support a custom logo.',
                ),
                'permalink_structure' => array(
                    'type' => 'string',
                    'description' => 'The post permalink structure, with at least one structure tag: "/%postname%/" (Post name), "/%year%/%monthnum%/%postname%/" and so on; a server without URL rewriting needs one starting with "/index.php/". "" (Plain) is refused.',
                ),
                'category_base' => array(
                    'type' => 'string',
                    'description' => 'The prefix of category archive URLs, e.g. "topics"; "" for WordPress\'s default (category).',
                ),
                'tag_base' => array(
                    'type' => 'string',
                    'description' => 'The prefix of tag archive URLs, e.g. "topic"; "" for WordPress\'s default (tag).',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Site\\Get_Post_Types' => array(
        'description' => 'Lists the registered WordPress post types the tools can reach: those with REST API access enabled, then custom types hidden from the REST API (`rest_api: false`) that have an admin screen, a private one only for a user who can edit its items. Returns { post_types: [{ slug, name, description, rest_base, hierarchical, rest_api }] }. The CPT tools (`wp_list_cpt_items`, `wp_get_cpt_item`, etc.) and every tool with a `post_type` argument accept either a type\'s `rest_base` or its `slug`; a hidden type is reached by its slug. Use this to find which post types exist.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Site\\Get_Taxonomies' => array(
        'description' => 'Lists the registered WordPress taxonomies (built-in and plugin-added) the tools can reach: those with REST API access enabled, then taxonomies hidden from the REST API (`rest_api: false`) that have an admin screen, a private one only for a user who can assign its terms; the term tools reach those by their slug. Returns { taxonomies: [{ slug, name, description, rest_base, types (post types it applies to), hierarchical, rest_api }] }. `hierarchical=true` means terms support parent/child nesting (like categories); `hierarchical=false` means flat (like tags). Use `rest_base` when calling REST taxonomy endpoints directly.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Site\\Get_Post_Statuses' => array(
        'description' => 'Lists all registered WordPress post statuses (built-in and plugin-added). Returns { statuses: [{ slug, name, public, queryable }] }. Built-in statuses: publish, future, draft, pending, private, trash. Plugin statuses (e.g. WooCommerce order statuses like wc-processing) are included if registered. Use this to discover valid values before filtering by status.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Site\\List_Disabled_Tools' => array(
        'description' => 'List what this WordPress site has but has switched off: tools, plugin integrations (WooCommerce, ACF, SEO plugins and others), abilities that plugins add, and external data providers that are not connected. None of these is in your tool list. Call it before telling the user that something cannot be done. With no arguments it returns the groups and how many items each holds. With `query` (a few words of the task, e.g. "woocommerce orders") or `group` it returns the items, each with where an administrator switches it on. A `query` also returns the tools it names that are switched on but that this connection or the user\'s role cannot use, with why. An item with state `plugin_setting_off` is switched off in another plugin\'s own settings, named in `where`. Read-only: it switches nothing on.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'query' => array(
                    'type' => 'string',
                    'description' => 'A few words of what the user wants, e.g. "woocommerce orders" or "search console clicks". Items are ranked by how many of these words they have.',
                ),
                'group' => array(
                    'type' => 'string',
                    'description' => 'A `group` value from the summary, e.g. "integration:woocommerce", to list only that group.',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 50,
                    'default' => 20,
                    'description' => 'Items per page.',
                ),
                'offset' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'default' => 0,
                    'description' => 'Items to skip, for the next page.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Site\\Read_Result' => array(
        'description' => 'Reads more of a tool result that was too long for one response. A long result arrives as its first part, starting with a line "[Partial result of ..." that names a `result_id` and the `offset` of the next part: call this tool with both to read on, and repeat with the new offset until a part ends with "[End of result.]". The parts joined in order are the original result exactly; one part alone is a slice of text, not a complete value, so never save a part back to the site. With `search`, returns the part that starts just before the first place the text is found at or after `offset`, instead of reading every part. A result is kept for 15 minutes and only for the connection that received it; after that, run the original read again (never a write: read the item it changed instead). This tool runs nothing again and changes nothing.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'result_id' => array(
                    'type' => 'string',
                    'description' => 'The `result_id` named in the first line of the partial result.',
                ),
                'offset' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'The byte to start at: the `offset` the previous part named. Default 0, the start of the result.',
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Text to find in the result, at or after `offset`, at most 200 characters. ASCII letters match in either case. The reply starts just before the first match and says where it is.',
                ),
            ),
            'required' => array(
                'result_id',
            ),
        ),
    ),
);
