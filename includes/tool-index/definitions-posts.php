<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Posts\\List_Posts' => array(
        'description' => 'Lists WordPress posts. Optional filters: `status` (publish/draft/pending/private/future/trash — default publish; use "any" to get all statuses), `statuses` (array of statuses, instead of status), `search`, `categories` (array of category IDs), `tags` (array of tag IDs), `author` (user ID), `author_exclude` (array of user IDs to exclude), `include` / `exclude` (arrays of post IDs; exclude and sticky false cannot be combined with include, which WordPress lets override them), `slug` (array of slugs), `sticky` (boolean), `has_password` (boolean), `post_mime_type`, `comment_count` (exact number of comments), `year` / `monthnum` / `day`, `after` / `before` (ISO 8601 date-time range on publish date), `date_query`, `tax_query`, `meta_key` / `meta_value` / `meta_compare`, `meta_query` (WP_Query structures from an allowlist; meta filters only on keys this caller could read: a protected key needs the right to edit every post, a status other than publish needs the right to read other authors\' posts in it, and a caller who cannot edit every post must also leave password-protected posts out: see has_password), `per_page` (max 100, default 10), `page`, `offset`, `orderby` (date/id/title/slug/modified/author/include/parent/menu_order/comment_count/meta_value/meta_value_num/rand — default date), `order` (asc/desc), `context` (view|edit — edit lists only posts you can edit), `raw_columns` (boolean, edit context only: each post also carries `raw`, every database column as stored, post_password masked — raw post_title, post_content and the rest). Returns { posts: [{ id, title, status, date, modified, slug, excerpt, has_excerpt, author, author_name, sticky, categories (array of IDs), tags (array of IDs), featured_media, link }], total, total_pages, page, per_page }. `excerpt` is the stored excerpt, whole; without one it is the first 20 words of the excerpt WordPress builds from the content, and `has_excerpt` is false. For CPT items use `wp_list_cpt_items`.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'status' => array(
                    'type' => 'string',
                    'description' => 'Post status filter (e.g. publish, draft, pending, private, future).',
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
                    'description' => 'Number of posts per page (1-100).',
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
                    'description' => 'Search query to filter posts.',
                ),
                'categories' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'description' => 'Array of category IDs to filter by.',
                ),
                'tags' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'description' => 'Array of tag IDs to filter by.',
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
                    'description' => 'Only posts published on or after this ISO 8601 date-time (e.g. "2026-01-01T00:00:00").',
                ),
                'before' => array(
                    'type' => 'string',
                    'description' => 'Only posts published on or before this ISO 8601 date-time (e.g. "2026-12-31T23:59:59").',
                ),
                'orderby' => array(
                    'type' => 'string',
                    'description' => 'Field to order results by. include orders by the include list; meta_value and meta_value_num need meta_key.',
                    'enum' => array(
                        'date',
                        'id',
                        'title',
                        'slug',
                        'modified',
                        'author',
                        'include',
                        'parent',
                        'menu_order',
                        'comment_count',
                        'meta_value',
                        'meta_value_num',
                        'rand',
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
                'statuses' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Several statuses at once (any registered status, or any). Use instead of status, not with it.',
                ),
                'include' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'description' => 'Only these post IDs.',
                ),
                'exclude' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'description' => 'Leave out these post IDs. Not with include: WordPress ignores an exclusion when include is given.',
                ),
                'slug' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Only posts with one of these slugs.',
                ),
                'offset' => array(
                    'type' => 'integer',
                    'description' => 'Skip this many posts (replaces page-based paging when set).',
                    'minimum' => 0,
                ),
                'sticky' => array(
                    'type' => 'boolean',
                    'description' => 'true: only sticky posts; false: no sticky posts (not with include, which WordPress lets override the exclusion).',
                ),
                'has_password' => array(
                    'type' => 'boolean',
                    'description' => 'true: only password-protected posts; false: only posts without a password. A meta filter from a caller who cannot edit every post needs false (or, with edit_posts and edit_published_posts, author set to their own user ID and no author_exclude).',
                ),
                'post_mime_type' => array(
                    'type' => 'string',
                    'description' => 'Only posts with this MIME type (WP_Query post_mime_type; posts normally have none).',
                ),
                'comment_count' => array(
                    'type' => 'integer',
                    'description' => 'Only posts with exactly this many comments.',
                    'minimum' => 0,
                ),
                'year' => array(
                    'type' => 'integer',
                    'description' => 'Only posts published in this year (four digits).',
                ),
                'monthnum' => array(
                    'type' => 'integer',
                    'description' => 'Only posts published in this month (1-12).',
                ),
                'day' => array(
                    'type' => 'integer',
                    'description' => 'Only posts published on this day of the month (1-31).',
                ),
                'date_query' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'object',
                    ),
                    'description' => 'WP_Query date_query clauses, all of which must match, e.g. [{"after":"2026-01-01","column":"post_modified"}]. Clause keys: year, month, monthnum, week, w, dayofyear, day, dayofweek, dayofweek_iso, hour, minute, second, after, before, inclusive, compare, column (post_date, post_date_gmt, post_modified, post_modified_gmt); an object holding clauses and relation (AND/OR) nests. At most 10 clauses, 3 levels.',
                ),
                'tax_query' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'object',
                    ),
                    'description' => 'WP_Query tax_query clauses, all of which must match, e.g. [{"taxonomy":"genre","field":"slug","terms":["sci-fi"]}]. Clause keys: taxonomy (one registered for posts), terms, field (term_id, slug, name, term_taxonomy_id), operator (IN, NOT IN, AND, EXISTS, NOT EXISTS), include_children; an object holding clauses and relation (AND/OR) nests. At most 10 clauses, 3 levels.',
                ),
                'meta_key' => array(
                    'type' => 'string',
                    'description' => 'Only posts that have this meta key (with meta_value: that value). Also the key meta_value / meta_value_num ordering uses.',
                ),
                'meta_value' => array(
                    'type' => 'string',
                    'description' => 'Meta value to compare with meta_key\'s value. Needs meta_key.',
                ),
                'meta_compare' => array(
                    'type' => 'string',
                    'description' => 'How meta_value is compared. Needs meta_key.',
                    'enum' => array(
                        '=',
                        '!=',
                        '>',
                        '>=',
                        '<',
                        '<=',
                        'LIKE',
                        'NOT LIKE',
                        'IN',
                        'NOT IN',
                        'BETWEEN',
                        'NOT BETWEEN',
                        'EXISTS',
                        'NOT EXISTS',
                        'REGEXP',
                        'NOT REGEXP',
                        'RLIKE',
                    ),
                ),
                'meta_query' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'object',
                    ),
                    'description' => 'WP_Query meta_query clauses, all of which must match, e.g. [{"key":"rating","value":"4","compare":">=","type":"NUMERIC"}]. Clause keys: key (required), value, compare, type; an object holding clauses and relation (AND/OR) nests. Keys follow the same readability rule as meta_key. At most 10 clauses, 3 levels.',
                ),
                'context' => array(
                    'type' => 'string',
                    'description' => 'view (default) lists posts you can read; edit lists only posts you can edit and needs edit_posts.',
                    'enum' => array(
                        'view',
                        'edit',
                    ),
                    'default' => 'view',
                ),
                'raw_columns' => array(
                    'type' => 'boolean',
                    'description' => 'Edit context only. Each post also carries raw: every database column as WordPress stores it (ID, post_author, post_date, post_date_gmt, post_content, post_title, post_excerpt, post_status, comment_status, ping_status, post_password (masked when set), post_name, to_ping, pinged, post_modified, post_modified_gmt, post_content_filtered, post_parent, guid, menu_order, post_type, post_mime_type, comment_count, filter). Default false.',
                    'default' => false,
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Posts\\Get_Post' => array(
        'description' => 'Gets a single WordPress post by ID. Returns { id, title, content, excerpt, status, date, modified, slug, link, format, categories (array of IDs), tags (array of IDs), featured_media (attachment ID), author (user ID), sticky, comment_status, ping_status, meta (object of registered post meta), content_sha256, content_bytes }. Content is returned as raw Gutenberg/HTML markup (not rendered). A page builder\'s stored layout (Elementor\'s `_elementor_data`) is left out of `meta` and named in `meta_left_out`: read it with `wp_get_page_layout`. For CPT items use `wp_get_cpt_item` instead. While WPML or Polylang is active the reply also carries `language` and `translations` ({ code: post ID }, only translations you can read). `content_sha256` and `content_bytes` are the SHA-256 (hex) and byte length of post_content as stored: compare them with a later reply to tell whether the content changed without reading it again.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post to retrieve.',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Posts\\Bulk_Update_Posts' => array(
        'description' => 'Updates up to 100 WordPress posts, pages or custom post type items in one call; the types can be mixed. Send exactly one of two forms. The same change to each: `post_ids` (array of IDs) with `fields` (object), e.g. {"post_ids":[12,14],"fields":{"status":"draft"}}. A different change to each: `updates` (array of objects, each a `post_id` and its fields), e.g. {"updates":[{"post_id":12,"title":"A"},{"post_id":14,"title":"B","slug":"b"}]}. The fields mean what they mean in the single update tools: only the fields sent change, and `categories`, `tags` and `tax_input` lists replace the current terms. The whole call is checked first: an unknown field, an ID named twice, an item without a field, more than 100 posts or status "trash" refuses it before anything is changed. Then each post is updated on its own, under the same permission checks as a single update, and one that fails does not stop the rest. Not for media files, or for a product\'s price or stock. Returns { requested, updated, failed, not_run, results }: `results` has one entry per post with `result` "updated" (with what the single tool returns, and `audit_id`, the ID of that update in the audit log), "failed" (with `error`) or "not_run" (the call ran out of time or reached a rate limit; send those posts again). When nothing was changed the call is an error that lists the reasons.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_ids' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'minItems' => 1,
                    'maxItems' => 100,
                    'description' => 'IDs of the posts, pages or items that all get the change in `fields` (1–100, each once).',
                ),
                'fields' => array(
                    'type' => 'object',
                    'properties' => array(
                        'title' => array(
                            'type' => 'string',
                        ),
                        'content' => array(
                            'type' => 'string',
                        ),
                        'status' => array(
                            'type' => 'string',
                            'description' => 'publish, draft, pending, private, future, or a custom status of this site; not trash.',
                        ),
                        'excerpt' => array(
                            'type' => 'string',
                        ),
                        'slug' => array(
                            'type' => 'string',
                        ),
                        'date' => array(
                            'type' => 'string',
                            'description' => 'ISO 8601, site time. Send date or date_gmt, not both.',
                        ),
                        'date_gmt' => array(
                            'type' => 'string',
                        ),
                        'author' => array(
                            'type' => 'integer',
                            'description' => 'User ID.',
                        ),
                        'featured_media' => array(
                            'type' => 'integer',
                            'description' => 'Image ID; 0 removes it.',
                        ),
                        'template' => array(
                            'type' => 'string',
                        ),
                        'comment_status' => array(
                            'type' => 'string',
                            'enum' => array(
                                'open',
                                'closed',
                            ),
                        ),
                        'ping_status' => array(
                            'type' => 'string',
                            'enum' => array(
                                'open',
                                'closed',
                            ),
                        ),
                        'password' => array(
                            'type' => 'string',
                            'description' => 'An empty string removes it.',
                        ),
                        'categories' => array(
                            'type' => 'array',
                            'items' => array(
                                'type' => 'integer',
                            ),
                            'description' => 'Posts only. Category IDs; replaces the current ones.',
                        ),
                        'tags' => array(
                            'type' => 'array',
                            'items' => array(
                                'type' => 'integer',
                            ),
                            'description' => 'Posts only. Tag IDs; replaces the current ones.',
                        ),
                        'tag_names' => array(
                            'type' => 'array',
                            'items' => array(
                                'type' => 'string',
                            ),
                            'description' => 'Posts only. Tag names; with tags they replace the current ones, and a missing tag is created.',
                        ),
                        'tax_input' => array(
                            'type' => 'object',
                            'description' => 'Taxonomy slug => list of term IDs, replacing that taxonomy\'s terms.',
                        ),
                        'format' => array(
                            'type' => 'string',
                            'description' => 'Posts only. standard, aside, chat, gallery, link, image, quote, status, video or audio.',
                        ),
                        'sticky' => array(
                            'type' => 'boolean',
                            'description' => 'Posts only.',
                        ),
                        'parent' => array(
                            'type' => 'integer',
                            'description' => 'Pages and hierarchical types only. The parent\'s ID.',
                        ),
                        'menu_order' => array(
                            'type' => 'integer',
                            'description' => 'Pages and custom types only.',
                        ),
                        'meta' => array(
                            'type' => 'object',
                            'description' => 'Meta key => value; only keys registered for the REST API are saved, the others are named in meta_ignored.',
                        ),
                        'clear' => array(
                            'type' => 'array',
                            'items' => array(
                                'type' => 'string',
                                'enum' => array(
                                    'title',
                                    'content',
                                    'excerpt',
                                ),
                            ),
                            'description' => 'Text fields to empty. An empty string sent for one of them is refused.',
                        ),
                        'resave' => array(
                            'type' => 'boolean',
                            'description' => 'true saves the post itself too when only meta, terms, the featured image, sticky, template or format change.',
                        ),
                    ),
                    'description' => 'The change made to every post in `post_ids`. At least one field.',
                ),
                'updates' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'post_id' => array(
                                'type' => 'integer',
                            ),
                            'expected_content_sha256' => array(
                                'type' => 'string',
                                'description' => 'Update this post only while its content still has this SHA-256.',
                            ),
                            'title' => array(
                                'type' => 'string',
                            ),
                            'content' => array(
                                'type' => 'string',
                            ),
                            'status' => array(
                                'type' => 'string',
                                'description' => 'publish, draft, pending, private, future, or a custom status of this site; not trash.',
                            ),
                            'excerpt' => array(
                                'type' => 'string',
                            ),
                            'slug' => array(
                                'type' => 'string',
                            ),
                            'date' => array(
                                'type' => 'string',
                                'description' => 'ISO 8601, site time. Send date or date_gmt, not both.',
                            ),
                            'date_gmt' => array(
                                'type' => 'string',
                            ),
                            'author' => array(
                                'type' => 'integer',
                                'description' => 'User ID.',
                            ),
                            'featured_media' => array(
                                'type' => 'integer',
                                'description' => 'Image ID; 0 removes it.',
                            ),
                            'template' => array(
                                'type' => 'string',
                            ),
                            'comment_status' => array(
                                'type' => 'string',
                                'enum' => array(
                                    'open',
                                    'closed',
                                ),
                            ),
                            'ping_status' => array(
                                'type' => 'string',
                                'enum' => array(
                                    'open',
                                    'closed',
                                ),
                            ),
                            'password' => array(
                                'type' => 'string',
                                'description' => 'An empty string removes it.',
                            ),
                            'categories' => array(
                                'type' => 'array',
                                'items' => array(
                                    'type' => 'integer',
                                ),
                                'description' => 'Posts only. Category IDs; replaces the current ones.',
                            ),
                            'tags' => array(
                                'type' => 'array',
                                'items' => array(
                                    'type' => 'integer',
                                ),
                                'description' => 'Posts only. Tag IDs; replaces the current ones.',
                            ),
                            'tag_names' => array(
                                'type' => 'array',
                                'items' => array(
                                    'type' => 'string',
                                ),
                                'description' => 'Posts only. Tag names; with tags they replace the current ones, and a missing tag is created.',
                            ),
                            'tax_input' => array(
                                'type' => 'object',
                                'description' => 'Taxonomy slug => list of term IDs, replacing that taxonomy\'s terms.',
                            ),
                            'format' => array(
                                'type' => 'string',
                                'description' => 'Posts only. standard, aside, chat, gallery, link, image, quote, status, video or audio.',
                            ),
                            'sticky' => array(
                                'type' => 'boolean',
                                'description' => 'Posts only.',
                            ),
                            'parent' => array(
                                'type' => 'integer',
                                'description' => 'Pages and hierarchical types only. The parent\'s ID.',
                            ),
                            'menu_order' => array(
                                'type' => 'integer',
                                'description' => 'Pages and custom types only.',
                            ),
                            'meta' => array(
                                'type' => 'object',
                                'description' => 'Meta key => value; only keys registered for the REST API are saved, the others are named in meta_ignored.',
                            ),
                            'clear' => array(
                                'type' => 'array',
                                'items' => array(
                                    'type' => 'string',
                                    'enum' => array(
                                        'title',
                                        'content',
                                        'excerpt',
                                    ),
                                ),
                                'description' => 'Text fields to empty. An empty string sent for one of them is refused.',
                            ),
                            'resave' => array(
                                'type' => 'boolean',
                                'description' => 'true saves the post itself too when only meta, terms, the featured image, sticky, template or format change.',
                            ),
                        ),
                        'required' => array(
                            'post_id',
                        ),
                    ),
                    'minItems' => 1,
                    'maxItems' => 100,
                    'description' => 'One object per post (1–100, each post once): its `post_id` and the fields to change on it. Use this instead of `post_ids` and `fields` when the values differ.',
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Posts\\Delete_Post' => array(
        'description' => 'Deletes a WordPress post by ID. Required: `post_id`. Optional: `force` (default false) — false moves the post to trash (recoverable via `wp_update_post` setting status="publish"/"draft"); true permanently deletes the post and its meta/revisions (irreversible). Returns { deleted: true, status, id, title }: `status` is "trash" when the post was moved to the Trash and "deleted" when it no longer exists, read from what WordPress did, not from `force`; if a plugin stops the trash or the delete, the call is an error. Prefer false (trash) unless permanent deletion is explicitly requested. For CPT items use `wp_delete_cpt_item` instead.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post to delete.',
                ),
                'force' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to bypass the trash and force deletion. Default is false.',
                    'default' => false,
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Posts\\Search_Posts' => array(
        'description' => 'Searches published posts by keyword, in every public post type or the one named in `subtype`. Never returns drafts, pending, private or scheduled posts, or media, so an empty result does not mean the item is missing; for those use wp_list_posts / wp_list_pages with `search` and `status: "any"`, or wp_list_media with `search`. Returns { results: [{ id, title, url (the permalink), type, subtype, snippet (only with `snippet: true`) }], total, total_pages, page, per_page, query }. To include terms, use wp_search.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'query' => array(
                    'type' => 'string',
                    'description' => 'The search query string.',
                ),
                'subtype' => array(
                    'type' => 'string',
                    'description' => 'Post type subtype to search within (e.g. post, page). Maps to the WP REST API /wp/v2/search "subtype" parameter. Omitting this searches all searchable post types (WP defaults "subtype" to "any").',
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
                    'description' => 'When true, include a `snippet` field on each result: a plain-text excerpt (HTML, shortcodes, and block markup stripped) windowed around the first match of the query. Lets you judge relevance or read the matched context without a follow-up wp_get_post per result. Default false (response is unchanged when omitted).',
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
    'Easy_MCP_AI\\Tools\\Posts\\Count_Posts' => array(
        'description' => 'Returns post counts grouped by status (publish, draft, pending, future, private, trash, auto-draft, inherit) for a given post type. Optional: `post_type` (default \'post\'). Returns { post_type (the `post_type` echoed back), counts } where `counts` is keyed by status with INTEGER values (WP returns numeric strings; this tool casts them). Useful for dashboard-style summaries — `wp_list_posts` only returns one filtered total per call. Every status is counted only for a user who can edit that post type (its own capability, e.g. edit_pages for pages); anyone else gets only the published count of a public type, with a `note` saying so, and is refused a type that is not public.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_type' => array(
                    'type' => 'string',
                    'description' => 'Post type slug. Defaults to "post".',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Posts\\Add_Post_Terms' => array(
        'description' => 'Adds (or replaces) terms on a post in a taxonomy registered for its post type; another taxonomy is refused and nothing changes. Required: `post_id`, `taxonomy`, `terms` (array of integer IDs or string slugs/names — wp_set_object_terms() handles both). Optional: `append` (boolean, default true — when true ADDS to existing terms; when false REPLACES the term set), `by` (auto|slug|id, default auto). With `by` auto, a purely numeric string in `terms` (e.g. a year-based slug like \'2026\') is coerced to a term ID; `by` slug treats every value as a slug or name, so \'2026\' stays a slug; `by` id treats every value as a term ID and refuses an ID that is not in the taxonomy. A slug or name that matches no term creates the term, as WordPress does — refused unless you may create terms there (edit_terms in a hierarchical taxonomy such as category, assign_terms in a flat one such as post_tag, the rule the REST API applies). Returns { post_id, taxonomy, terms_input: array<int|string>, term_taxonomy_ids: array<int>, append: bool, changed: bool (false when the post already had exactly this result), created_terms: array<string> (the values that created a new term), post_terms: [{ id (term ID), name, slug }] (every term the post has in the taxonomy after the call, including ones it already had: with append true a default such as Uncategorized stays; null if it could not be read back) }. Verifies edit_post on the post and the taxonomy\'s assign_terms cap.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The post ID to assign terms to.',
                ),
                'taxonomy' => array(
                    'type' => 'string',
                    'description' => 'Taxonomy slug (e.g. category, post_tag, product_cat).',
                ),
                'terms' => array(
                    'type' => 'array',
                    'description' => 'Array of term IDs (integer) or slugs (string).',
                    'items' => array(
                        'oneOf' => array(
                            array(
                                'type' => 'integer',
                            ),
                            array(
                                'type' => 'string',
                            ),
                        ),
                    ),
                ),
                'append' => array(
                    'type' => 'boolean',
                    'description' => 'When true (default) adds to existing terms; when false replaces the term set.',
                    'default' => true,
                ),
                'by' => array(
                    'type' => 'string',
                    'description' => 'How terms values are read. auto (default): integers and digit-only strings are term IDs, other strings slugs or names. slug: every value is a slug or name (a digit-only slug such as 2026 stays a slug). id: every value is a term ID, and an ID not in the taxonomy is refused.',
                    'enum' => array(
                        'auto',
                        'slug',
                        'id',
                    ),
                    'default' => 'auto',
                ),
            ),
            'required' => array(
                'post_id',
                'taxonomy',
                'terms',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Posts\\Replace_In_Post' => array(
        'description' => 'Performs search-and-replace inside ONE field of a post without re-uploading the full content. Required: `id`, `field` (post_content|post_excerpt|post_title), `search`, `replace`. Optional: `regex` (default false), `max_replacements` (-1 = unlimited), `expected_count` (refuse unless `search` matches exactly this many times). Refused with nothing written: no match, `search` equal to `replace` (literal mode), and in post_content an edit that would change which blocks there are or their order or nesting, or change a block\'s settings without its HTML (use wp_update_post_blocks for those). A Customizer changeset (pending Customizer changes) is refused: use wp_update_theme_mod. A post holding a plugin\'s own settings (a WPForms form or template, a Meta Box or ACF definition, or a revision of one) is refused, whether or not the plugin is active. In post_content, a page Flatsome or Divi builds from its content is refused, and one WPBakery builds needs `expected_count` and takes only an edit of text or attribute values that leaves every shortcode in place. A template, template part, the global styles, Additional CSS or another theme post needs what its own appearance tool needs. Limits: field 1 MB (20 KB in regex mode), result 2 MB, pattern 500 chars. Regex mode also rejects nested quantifiers and lowers pcre.backtrack_limit. Site owners can disable regex entirely via the `easy_mcp_ai_replace_in_post_allow_regex` filter. Returns { id, field, changed, matches_found, replacements_count, content_length_before, content_length_after, blocks_changed (post_content with blocks, when the edit changed any), content_sha256, content_bytes (of post_content as stored) }. To count or locate the matches first without editing, use wp_find_in_post with the same search. Major token-saver for small edits to large posts.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post to modify.',
                ),
                'field' => array(
                    'type' => 'string',
                    'description' => 'Which field to operate on.',
                    'enum' => array(
                        'post_content',
                        'post_excerpt',
                        'post_title',
                    ),
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'String (or regex pattern body) to find.',
                ),
                'replace' => array(
                    'type' => 'string',
                    'description' => 'Replacement string. Pass an empty string to delete each match.',
                ),
                'regex' => array(
                    'type' => 'boolean',
                    'description' => 'Treat `search` as a PCRE pattern body (delimiter-less; / will be used). Default false.',
                    'default' => false,
                ),
                'max_replacements' => array(
                    'type' => 'integer',
                    'description' => 'Cap on number of replacements; -1 = unlimited. Default -1.',
                    'default' => -1,
                ),
                'expected_count' => array(
                    'type' => 'integer',
                    'description' => 'Optional. How many times `search` must match in the field. Any other number is refused before anything is written, with the number found. Counts every match, also those max_replacements leaves. Required for the post_content of a page built with WPBakery.',
                ),
            ),
            'required' => array(
                'id',
                'field',
                'search',
                'replace',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Posts\\Find_In_Post' => array(
        'description' => 'Counts and locates text in one field of up to 20 posts without returning their content: the read half of wp_replace_in_post. Required: `ids` (1-20 post IDs) and `queries` (1-10 strings, each up to 500 bytes). Optional: `field` (post_content, the default, post_excerpt or post_title), `regex` (default false: each query is a PCRE pattern body, with the same limits as wp_replace_in_post), `case_sensitive` (default true), `max_matches` (0-20, default 0: counts only; above 0, up to that many locations per post and query), `context` (0-200 bytes of text each side of a location, default 60). Counts are of the field as stored, markup included (`<a href` counts the links), non-overlapping, and a literal count equals the `matches_found` wp_replace_in_post reports for the same search. A regex runs on the whole field (20 KB at most), so a match across blocks counts. Returns { queries, posts: [{ id, field, bytes, sha256, counts, matches?, incomplete?, block_paths?, builder?, error? }], truncated? }: `counts[i]` is for `queries[i]`, and null (never 0) when it could not be counted, with the reason in `incomplete` (field_too_large, time_budget, backtrack_limit, invalid_utf8, regex_error). `sha256` and `bytes` describe the field as stored; for post_content they equal the `content_sha256` and `content_bytes` the post read and write tools return. Each location is { query (index), offset (bytes), length, snippet, and for post_content block_path (the path wp_get_post_blocks shows) and in (html; delimiter: a block\'s name or settings; between: whitespace between blocks), spans_blocks when the match ends in another block }; `block_paths` explains a post whose paths are not given. `builder` names a page builder that does not render the page from post_content. A post that does not exist or that you cannot edit gets `error` and the others still answer. Locations are left out (`truncated: true`) to keep the reply within 64 KB; counts, errors and their reasons never are. Read only: nothing is written or paused for approval.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'ids' => array(
                    'type' => 'array',
                    'description' => 'The IDs of the posts, pages or custom post type items to read (1-20).',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'minItems' => 1,
                    'maxItems' => 20,
                ),
                'queries' => array(
                    'type' => 'array',
                    'description' => 'The texts (or, with regex, pattern bodies) to count (1-10, each up to 500 bytes).',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'minItems' => 1,
                    'maxItems' => 10,
                ),
                'field' => array(
                    'type' => 'string',
                    'description' => 'Which field to read. Default post_content.',
                    'enum' => array(
                        'post_content',
                        'post_excerpt',
                        'post_title',
                    ),
                    'default' => 'post_content',
                ),
                'regex' => array(
                    'type' => 'boolean',
                    'description' => 'Treat each query as a PCRE pattern body (no delimiters; / is used). Default false.',
                    'default' => false,
                ),
                'case_sensitive' => array(
                    'type' => 'boolean',
                    'description' => 'Match letter case exactly. Default true.',
                    'default' => true,
                ),
                'max_matches' => array(
                    'type' => 'integer',
                    'description' => 'Locations to return per post and query (0-20). Default 0: counts only.',
                    'minimum' => 0,
                    'maximum' => 20,
                    'default' => 0,
                ),
                'context' => array(
                    'type' => 'integer',
                    'description' => 'Bytes of text each side of a location (0-200). Default 60.',
                    'minimum' => 0,
                    'maximum' => 200,
                    'default' => 60,
                ),
            ),
            'required' => array(
                'ids',
                'queries',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Posts\\Create_Preview_Link' => array(
        'description' => 'Creates a temporary preview link for an unpublished post, page or custom post type item (draft, pending, scheduled or private). Opening the link shows the item rendered by the theme exactly as a visitor will see it once published, with no login, so a browser or fetch tool can check layout, images and styling. Required: `post_id`. Optional: `expires_in_minutes` (5–1440, default 60). Anyone with the link can view the item until it expires; a link cannot be revoked early, and stops working if you lose edit access to the item. The page shows the item as saved when it is opened, so after editing ask for a new link, since a fetch tool may return its cached copy of an old URL. A published item is refused with its public URL. Requires edit access to the item. Returns { post_id, post_type, status, url, expires_at, expires_in_minutes, notice }. Elementor\'s own elementor/create-preview-link ability, where a site offers it, makes a link that expires 5 minutes after it is made: give a person this tool\'s link instead.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'ID of the post, page or custom post type item to preview.',
                ),
                'expires_in_minutes' => array(
                    'type' => 'integer',
                    'description' => 'How long the link works, in minutes: 5 to 1440 (24 hours). Default 60.',
                    'minimum' => 5,
                    'maximum' => 1440,
                    'default' => 60,
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Posts\\Duplicate_Post' => array(
        'description' => 'Duplicates a post, page or custom post type item into a new one of the same type. Required: `post_id`. Optional: `title` (default: the original\'s title), `status` (draft/pending/private/publish, default draft; under Draft mode New content the copy is a draft, under Strict publish and private are refused). Copies the content, excerpt, terms of every taxonomy shown in the REST API, featured image, page template, post format, parent, menu order, comment and ping settings, password and post meta, page-builder layouts such as Elementor\'s included. Not copied: the date, slug (WordPress makes a new one), author (you become the author), sticky flag, comments, child pages and the original\'s editing history. Requires permission to edit the original and, for a custom post type item, the access wp_create_cpt_item needs. Refuses media, revisions, menu items, site editor entities and WooCommerce products. Returns { id, source_id, post_type, title, status, link, copied_meta_keys }, plus `skipped_meta_keys` (a Pods field Pods keeps outside the meta rows among them: set it in Pods on the copy), `skipped_taxonomies`, `skipped_template`, `skipped_featured_media` (a featured image ID naming no post or no image), `skipped_format` (a stored post format WordPress does not know) or `skipped_fields` (menu_order, parent) when something was left out, `content_filtered: true` when WordPress filtered HTML from the content because you cannot post unfiltered HTML, and `status_error` when the copy was created but stayed a draft. An error after the copy was created (a meta key WordPress refused) names the draft. To put a reviewed copy live in place of a published original, keeping its URL, use wp_republish_post, never a publish of the copy (`next` says so when it applies).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'ID of the post, page or custom post type item to duplicate.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'Title of the copy. Default: the original\'s title.',
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'Status of the copy. "publish" and "private" need permission to publish this post type.',
                    'enum' => array(
                        'draft',
                        'pending',
                        'private',
                        'publish',
                    ),
                    'default' => 'draft',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Posts\\Republish_Post' => array(
        'description' => 'Puts a reviewed draft copy live in place of its published original in one call, so the original keeps its ID, URL, comments and menu entries. Use it when the user approves a draft copy (from wp_duplicate_post, or Yoast Duplicate Post\'s Rewrite & Republish) and asks to put it live, publish it or make it replace the page: never publish the copy itself (that makes a second page at another URL), and never unpublish the original or move its slug. Required: `copy_id`. Optional: `original_id` (default: its source). Writes the copy\'s title, content, excerpt, featured image, template, format, terms and meta into the original; meta keys only the original has are kept. A copy built with Elementor brings its layout through Elementor\'s own save, and an Elementor original replaced by a copy built without Elementor is switched off Elementor. The original keeps its slug, status, date, author, parent, menu order and comment settings. Saves a revision of the original first, then moves the copy to the trash. When the title changes, block-theme menu links to the original still labelled with the old title get the new one (WordPress keeps their stored label); other labels are kept. Refuses when the copy is already published or scheduled, or the original is not published, when they are of different types, when the copy would change a field a plugin (Yoast SEO, Rank Math) restricts for your role, when someone else has the original open in an editor, or while a page builder edit of the original is being saved. Returns { changed, id, copy_id, post_type, title, link, revision_id, audit_id, copy_status, copied_meta_keys, restore (how to undo it) }, plus `kept_meta_keys`, `skipped_meta_keys` (Pods fields kept outside the meta rows among them: set those in Pods), `skipped_taxonomies`, `skipped_template`, `skipped_format`, `builder`, `content_filtered`, `copy_error`, `warnings`, `navigation_labels_updated` (menus changed, each with the revision that undoes it) and `navigation_labels_kept` (links left as they are, and why) when they apply.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'copy_id' => array(
                    'type' => 'integer',
                    'description' => 'ID of the reviewed copy: a draft, pending or private post of the same type as the original.',
                ),
                'original_id' => array(
                    'type' => 'integer',
                    'description' => 'ID of the published post the copy replaces. Default: the post the copy was made from (wp_duplicate_post and Yoast Duplicate Post record it).',
                ),
            ),
            'required' => array(
                'copy_id',
            ),
        ),
    ),
);
