<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Pages\\List_Pages' => array(
        'description' => 'Lists WordPress pages. Optional: `status` (publish/draft/pending/private/future/trash/any — default publish), `search`, `parent` (filter by parent page ID; use 0 for top-level only), `parent_exclude` (parent page IDs to leave out; not with `parent`), `include` or `exclude` (page IDs; not both), `slug` (list of slugs), `author` (user ID), `author_exclude` (array of user IDs to exclude), `after` / `before` (ISO 8601 date-time range on publish date), `has_password` (true/false), `date_query` / `tax_query` / `meta_query` (WP_Query clause lists, at most 10 clauses, 3 levels; tax_query only on taxonomies registered for pages and shown in the REST API; meta_query only on meta keys registered with show_in_rest for pages, needs edit_posts, never on plugin-integration SEO keys, and with a status other than publish also edit_others_pages (private: read_private_pages; any: both)), `per_page` (default 10, max 100), `page`, `offset` (skip N pages; replaces `page`), `orderby` (date/id/title/slug/modified/menu_order/parent/author/include/comment_count/rand/meta_value/meta_value_num — default date; meta_value needs a meta_query), `order` (asc/desc), `context` (view by default; edit lists only pages you can edit), `raw_columns` (boolean, with context edit only: each page also carries `raw`, every database column as stored, post_password masked — raw post_title, post_name, post_date, comment_count and the rest). Returns { pages: [{ id, title, status, date, modified, slug, parent, menu_order, link, raw (only with raw_columns) }], total, total_pages, page, per_page }. Pages are hierarchical — use `parent` to browse the tree.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'status' => array(
                    'type' => 'string',
                    'description' => 'Page status filter (e.g. publish, draft, pending, private, future).',
                    'enum' => array(
                        'publish',
                        'draft',
                        'pending',
                        'private',
                        'future',
                        'trash',
                        'any',
                    ),
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of pages per page (1-100).',
                    'default' => 10,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number for pagination.',
                    'default' => 1,
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Search query to filter pages.',
                ),
                'parent' => array(
                    'type' => 'integer',
                    'description' => 'Parent page ID to filter by.',
                ),
                'author' => array(
                    'type' => 'integer',
                    'description' => 'Author user ID to filter by.',
                ),
                'author_exclude' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'description' => 'Array of author user IDs to EXCLUDE from results.',
                ),
                'after' => array(
                    'type' => 'string',
                    'description' => 'Only pages published on or after this ISO 8601 date-time (e.g. "2026-01-01T00:00:00").',
                ),
                'before' => array(
                    'type' => 'string',
                    'description' => 'Only pages published on or before this ISO 8601 date-time (e.g. "2026-12-31T23:59:59").',
                ),
                'orderby' => array(
                    'type' => 'string',
                    'description' => 'Field to order results by. include keeps the order of include; meta_value / meta_value_num sort by the first meta_query clause\'s key and need meta_query.',
                    'enum' => array(
                        'date',
                        'id',
                        'title',
                        'slug',
                        'modified',
                        'menu_order',
                        'parent',
                        'author',
                        'include',
                        'comment_count',
                        'rand',
                        'meta_value',
                        'meta_value_num',
                    ),
                    'default' => 'date',
                ),
                'order' => array(
                    'type' => 'string',
                    'description' => 'Order direction.',
                    'enum' => array(
                        'asc',
                        'desc',
                    ),
                    'default' => 'desc',
                ),
                'context' => array(
                    'type' => 'string',
                    'description' => 'view (default): pages you can read. edit: only pages you can edit (needs edit_pages).',
                    'enum' => array(
                        'view',
                        'edit',
                    ),
                    'default' => 'view',
                ),
                'include' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'description' => 'Only these IDs (non-empty). With orderby "include", results keep this order.',
                ),
                'exclude' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'description' => 'IDs to leave out. Not with include: WordPress ignores an exclusion when include is given.',
                ),
                'slug' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Only items with one of these slugs (post_name).',
                ),
                'offset' => array(
                    'type' => 'integer',
                    'description' => 'Skip this many matching items. Replaces page: send one or the other.',
                    'minimum' => 0,
                ),
                'has_password' => array(
                    'type' => 'boolean',
                    'description' => 'true: only password-protected items; false: only items without a password.',
                ),
                'date_query' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'object',
                    ),
                    'description' => 'WP_Query date clauses (at most 10, nested 3 levels), joined with AND, e.g. [{"after": "2026-01-01", "before": {"year": 2026, "month": 6}}]. Clause keys: after, before, year, month, monthnum, week, w, dayofyear, day, dayofweek, dayofweek_iso, hour, minute, second, inclusive, compare, column (post_date, post_date_gmt, post_modified, post_modified_gmt). For OR, put clauses in one item: {"relation": "OR", "0": {...}, "1": {...}}.',
                ),
                'tax_query' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'object',
                    ),
                    'description' => 'WP_Query taxonomy clauses (at most 10, nested 3 levels), joined with AND, e.g. [{"taxonomy": "genre", "field": "slug", "terms": ["drama"]}]. Clause keys: taxonomy (registered for this post type and shown in the REST API), field (term_id, slug, name; default term_id), terms, operator (IN, NOT IN, AND, EXISTS, NOT EXISTS), include_children. For OR, put clauses in one item with "relation": "OR".',
                ),
                'meta_query' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'object',
                    ),
                    'description' => 'WP_Query meta clauses (at most 10, nested 3 levels), joined with AND, e.g. [{"key": "price", "value": 10, "compare": ">", "type": "NUMERIC"}]. Clause keys: key (required; a meta key registered with show_in_rest for this post type, the keys wp_get_post_meta shows; plugin-integration SEO keys are refused), value, compare, type. Needs the edit_posts capability, and with a status other than publish also the type\'s edit_others_posts (private: read_private_posts; any: both). For OR, put clauses in one item with "relation": "OR".',
                ),
                'raw_columns' => array(
                    'type' => 'boolean',
                    'description' => 'Edit context only. Each item also carries raw: every database column as WordPress stores it (ID, post_author, post_date, post_date_gmt — 0000-00-00 00:00:00 for an unscheduled draft —, post_content, post_title, post_excerpt, post_status, comment_status, ping_status, post_password (masked when set), post_name, to_ping, pinged, post_modified, post_modified_gmt, post_content_filtered, post_parent, guid, menu_order, post_type, post_mime_type, comment_count, filter). Default false.',
                    'default' => false,
                ),
                'parent_exclude' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'description' => 'Leave out items whose parent is one of these IDs (0 = top-level items). Hierarchical types only; not with parent, which WordPress lets override it.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Pages\\Get_Page' => array(
        'description' => 'Gets a single WordPress page by ID. Returns { id, title, content, excerpt, status, date, modified, slug, link, parent (0 if top-level), menu_order, template, author, meta, content_sha256, content_bytes }. Content returned as raw Gutenberg/HTML markup. A page builder\'s stored layout (Elementor\'s `_elementor_data`) is left out of `meta` and named in `meta_left_out`: read it with `wp_get_page_layout`. For CPT items use `wp_get_cpt_item` instead. While WPML or Polylang is active the reply also carries `language` and `translations` ({ code: post ID }, only translations you can read). `content_sha256` and `content_bytes` are the SHA-256 (hex) and byte length of post_content as stored: compare them with a later reply to tell whether the content changed without reading it again.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'page_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the page to retrieve.',
                ),
            ),
            'required' => array(
                'page_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Pages\\Delete_Page' => array(
        'description' => 'Deletes a WordPress page by ID. Required: `page_id`. Optional: `force` (default false) — false moves to trash (recoverable); true permanently deletes the page and its meta/revisions (irreversible). Child pages are NOT deleted when a parent is deleted. On a permanent delete (force=true), children are re-parented to the deleted page\'s own parent (not necessarily top-level). When the page is merely trashed (the default, force=false), children are left untouched. Returns { deleted: true, status, id, title }: `status` is "trash" when the page was moved to the Trash and "deleted" when it no longer exists, read from what WordPress did, not from `force`; if a plugin stops the trash or the delete, the call is an error. For CPT items use `wp_delete_cpt_item` instead.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'page_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the page to delete.',
                ),
                'force' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to bypass the trash and force deletion. Default is false.',
                    'default' => false,
                ),
            ),
            'required' => array(
                'page_id',
            ),
        ),
    ),
);
