<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Site\\Get_Site_Settings' => array(
        'description' => 'Retrieves the current WordPress site settings. Returns { title, description, url, email (admin email), timezone, date_format, time_format, start_of_week, language, use_smilies, default_category, default_post_format, posts_per_page, show_on_front, page_on_front, page_for_posts, default_ping_status, default_comment_status, site_logo, site_icon }. Requires `manage_options` capability (administrators only).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Site\\Update_Site_Settings' => array(
        'description' => 'Updates WordPress site settings (PATCH semantics — only supplied fields change). Editable: `title`, `description` (tagline), `timezone` (e.g. "Europe/London"; `timezone_string` is accepted as an alias; a timezone WordPress does not know is refused and nothing is changed), `date_format` (e.g. "F j, Y"), `time_format` (e.g. "g:i a"), `posts_per_page` (integer; -1 shows every post, as WordPress allows), `language` (the site locale, e.g. "de_DE"; "en_US" or "" for English; only a language already installed on this site is accepted — any other is refused and nothing is changed, because WordPress would silently keep the current one), and the homepage: `show_on_front` ("posts" for the latest posts, "page" for a static page), `page_on_front` (the static homepage) and `page_for_posts` (the page that lists posts) — page IDs of published pages, 0 clears one. To make a page the homepage, send `show_on_front: "page"` with `page_on_front`; a page ID while the homepage shows posts, the same page for both, or a page that is not published is refused. `site_icon` (the browser tab and app icon) and `site_logo` take the attachment ID of an image in the media library (wp_list_media), 0 removes one; an ID that is not an image you can read is refused, and so is a logo on a classic theme without custom logo support. Any other key is refused and nothing is changed: admin email, permalinks and site URL are not editable here (wp-admin > Settings). Requires `manage_options`. Changes take effect immediately; a new language applies from the next request. Returns { updated, changed_fields, unchanged_fields, title, description, show_on_front, page_on_front, page_for_posts, language (only when sent), site_icon and site_icon_url (only when site_icon was sent), site_logo (only when sent) }: `updated` is true when at least one setting changed its stored value (for site_icon and site_logo, the attachment WordPress reads to show it), and false, with `changed_fields` empty, when every setting sent already had that value.',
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
                    'description' => 'The site timezone string (e.g. America/New_York, Europe/London). This is the WP REST API settings field name.',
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
                    'description' => 'ID of a published page to use as the homepage; 0 clears it. Needs show_on_front "page".',
                ),
                'page_for_posts' => array(
                    'type' => 'integer',
                    'description' => 'ID of a published page that lists the latest posts; 0 clears it. Needs show_on_front "page".',
                ),
                'site_icon' => array(
                    'type' => 'integer',
                    'description' => 'Attachment ID of an image in the media library to use as the site icon (browser tab and app icon; WordPress asks for a square image of at least 512 by 512 pixels); 0 removes it.',
                ),
                'site_logo' => array(
                    'type' => 'integer',
                    'description' => 'Attachment ID of an image in the media library to use as the site logo; 0 removes it. Refused on a classic theme that does not support a custom logo.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Site\\Get_Post_Types' => array(
        'description' => 'Lists the registered WordPress post types the tools can reach: those with REST API access enabled, then custom types hidden from the REST API (`rest_api: false`) that are public with an admin screen. Returns { post_types: [{ slug, name, description, rest_base, hierarchical, rest_api }] }. The CPT tools (`wp_list_cpt_items`, `wp_get_cpt_item`, etc.) and every tool with a `post_type` argument accept either a type\'s `rest_base` or its `slug`; a hidden type is reached by its slug, and only through the CPT tools. Use this to find which post types exist.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Site\\Get_Taxonomies' => array(
        'description' => 'Lists the registered WordPress taxonomies (built-in and plugin-added) the tools can reach: those with REST API access enabled, then public taxonomies hidden from the REST API (`rest_api: false`) that belong to a hidden post type the CPT tools open; the term tools reach those by their slug. Returns { taxonomies: [{ slug, name, description, rest_base, types (post types it applies to), hierarchical, rest_api }] }. `hierarchical=true` means terms support parent/child nesting (like categories); `hierarchical=false` means flat (like tags). Use `rest_base` when calling REST taxonomy endpoints directly.',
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
