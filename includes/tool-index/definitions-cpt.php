<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\CPT\\List_CPT_Items' => array(
        'description' => 'Lists items of any custom post type (CPT) shown in the REST API, or hidden from it but public with an admin screen. Required: `rest_base` (e.g. "product", "events", "movies"), or the post_type slug, which is also accepted (a hidden type by its slug). `wp_get_post_types` lists every post type with its slug and rest_base. Optional, each detailed on its property: `per_page` (default 10, max 100), `page` or `offset`, `search`, `status` (default publish), `include` or `exclude` (not both), `slug`, `author` or `author_exclude` (not both), `parent` or `parent_exclude` (not both), `after` / `before`, `has_password`, `date_query` / `tax_query` / `meta_query` (WP_Query clause lists; meta_query needs edit_posts and only keys registered with show_in_rest for the type), `orderby` (default date), `order` (default desc), `context` (edit by default: only items you can edit; view: items you can read, for callers without edit access), `raw_columns` (edit context only: each item also carries `raw`, every database column as stored, post_password masked). Returns { items: [{ id, title, status, date, modified, link, slug, raw (only with raw_columns), template_type (Elementor templates only: page, section, kit, …) }], total, total_pages, page, per_page, rest_base }. The tool is listed for every caller, but WordPress enforces each type\'s own edit capability on the request (edit_posts, or a custom one like WooCommerce\'s edit_products), so a caller may get a permission error on a specific CPT.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'rest_base' => array(
                    'type' => 'string',
                    'description' => 'The post type\'s REST base (e.g. "product", "books"); its post type slug (e.g. "book") is also accepted.',
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'Status filter. Default: publish.',
                    'default' => 'publish',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Items per page. Default: 10.',
                    'default' => 10,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number. Default: 1.',
                    'default' => 1,
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Search keyword.',
                ),
                'orderby' => array(
                    'type' => 'string',
                    'description' => 'Sort by: date, id, title, slug, modified, author, parent, include (the order of include), menu_order (types with page-attributes), comment_count, rand, meta_value or meta_value_num (by the first meta_query clause\'s key; needs meta_query). Default: date.',
                    'default' => 'date',
                ),
                'order' => array(
                    'type' => 'string',
                    'description' => 'Sort direction: asc, desc. Default: desc.',
                    'default' => 'desc',
                ),
                'context' => array(
                    'type' => 'string',
                    'description' => 'edit (default): only items you can edit, with raw titles. view: items you can read (published ones for anyone), for callers without edit access.',
                    'enum' => array(
                        'view',
                        'edit',
                    ),
                    'default' => 'edit',
                ),
                'author' => array(
                    'type' => 'integer',
                    'description' => 'Only items by this user ID. Refused when the post type does not support "author".',
                ),
                'author_exclude' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'description' => 'User IDs whose items are left out. Refused when the post type does not support "author".',
                ),
                'parent' => array(
                    'type' => 'integer',
                    'description' => 'Only children of this item ID (0 = top-level items only). Refused when the post type is not hierarchical.',
                ),
                'after' => array(
                    'type' => 'string',
                    'description' => 'Only items published on or after this ISO 8601 date-time.',
                ),
                'before' => array(
                    'type' => 'string',
                    'description' => 'Only items published on or before this ISO 8601 date-time.',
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
            'required' => array(
                'rest_base',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\CPT\\Get_CPT_Item' => array(
        'description' => 'Gets a single custom post type (CPT) item by REST base + item ID, also of a type hidden from the REST API but public with an admin screen. Required: `rest_base` (the CPT\'s rest_base, or its post_type slug — `wp_get_post_types` lists both; a hidden type by its slug) and `item_id`. Returns a fixed set of fields: { id, title, content, excerpt, status, date, modified, slug, link, content_sha256, content_bytes }. It does NOT include custom `register_rest_field` extensions (e.g. ACF fields) — those are silently discarded. For built-in post types use `wp_get_post` / `wp_get_page` instead — those have richer schemas. This tool is listed as `read` for all callers regardless of the target CPT, but WordPress enforces edit-level access on the underlying REST request (some CPTs require edit_posts, others a custom capability like WooCommerce\'s edit_products) — a low-privilege caller may still see a permission error on specific CPTs even though the tool itself is visible. While WPML or Polylang is active the reply also carries `language` and `translations` ({ code: post ID }, only translations you can read). `content_sha256` and `content_bytes` are the SHA-256 (hex) and byte length of post_content as stored: compare them with a later reply to tell whether the content changed without reading it again.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'rest_base' => array(
                    'type' => 'string',
                    'description' => 'The post type\'s REST base (e.g. "product", "books"); its post type slug (e.g. "book") is also accepted.',
                ),
                'item_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the item to retrieve.',
                ),
            ),
            'required' => array(
                'rest_base',
                'item_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\CPT\\Delete_CPT_Item' => array(
        'description' => 'Deletes a custom post type (CPT) item, also of a type hidden from the REST API but public with an admin screen. Required: `rest_base` (the CPT\'s rest_base, or its post_type slug; a hidden type by its slug) + `item_id`. Optional: `force` — false (default) moves the item to the Trash; true permanently deletes (irreversible). Trashed items can be restored via `wp_update_cpt_item` setting status="draft" or "publish". When the site has no Trash (EMPTY_TRASH_DAYS is 0) or a plugin turns it off for the type, WordPress refuses force=false with a 501 `rest_trash_not_supported` error and deletes nothing; send force=true to delete the item for good. Returns { deleted: true, status, id }: `status` is "trash" when the item was moved to the Trash and "deleted" when it no longer exists, read from what WordPress did, not from `force`; if a plugin stops the trash or the delete, the call is an error. This tool is listed as `read` for all callers regardless of the target CPT, but WordPress enforces the CPT\'s own write capability on the underlying REST request (some require edit_posts, others a custom capability like WooCommerce\'s edit_products) — a low-privilege caller may still see a permission error even though the tool is visible.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'rest_base' => array(
                    'type' => 'string',
                    'description' => 'The post type\'s REST base (e.g. "product", "books"); its post type slug (e.g. "book") is also accepted.',
                ),
                'item_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the item to delete.',
                ),
                'force' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to bypass the trash and force deletion.',
                    'default' => false,
                ),
            ),
            'required' => array(
                'rest_base',
                'item_id',
            ),
        ),
    ),
);
