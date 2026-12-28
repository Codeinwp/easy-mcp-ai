<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Taxonomy\\List_Categories' => array(
        'description' => 'Lists WordPress categories. Optional: `search`, `parent` (filter by parent ID; use 0 for top-level only), `per_page` (default 100), `page`, `orderby` (id/name/slug/count/include — default name), `order` (asc/desc), `hide_empty` (boolean, default false). Returns { categories: [{ id, name, slug, description, parent, count }], total, total_pages, page, per_page }. Categories are hierarchical — use `parent` to walk the tree.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of categories per page (1-100).',
                    'default' => 100,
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
                    'description' => 'Search query to filter categories.',
                ),
                'parent' => array(
                    'type' => 'integer',
                    'description' => 'Parent category ID to filter by.',
                ),
                'hide_empty' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to hide categories with no posts assigned.',
                    'default' => false,
                ),
                'orderby' => array(
                    'type' => 'string',
                    'description' => 'Field to order results by.',
                    'enum' => array(
                        'id',
                        'name',
                        'slug',
                        'count',
                        'include',
                    ),
                    'default' => 'name',
                ),
                'order' => array(
                    'type' => 'string',
                    'description' => 'Sort direction.',
                    'enum' => array(
                        'asc',
                        'desc',
                    ),
                    'default' => 'asc',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\Get_Category' => array(
        'description' => 'Gets a single WordPress category by ID. Returns { id, name, slug, description, parent (0 if top-level), count (number of posts assigned) }. To get children, call `wp_list_categories` with `parent` = this ID.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'category_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the category to retrieve.',
                ),
            ),
            'required' => array(
                'category_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\Create_Category' => array(
        'description' => 'Creates a new WordPress category (hierarchical taxonomy). Required: `name`. Optional: `slug` (auto-derived from name if omitted), `description`, `parent` (ID of parent category — 0 = top-level; categories support nesting unlike tags). Returns { id, name, slug }. A duplicate name under the same parent is rejected with a term_exists error; a same-named category under a different parent is allowed and its slug gets a numeric suffix (e.g. news-2) to stay unique.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'name' => array(
                    'type' => 'string',
                    'description' => 'The name for the category.',
                ),
                'slug' => array(
                    'type' => 'string',
                    'description' => 'The slug for the category.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'The description for the category. WordPress keeps the HTML it allows in a term description, such as links and bold text.',
                ),
                'parent' => array(
                    'type' => 'integer',
                    'description' => 'The parent category ID.',
                ),
            ),
            'required' => array(
                'name',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\Update_Category' => array(
        'description' => 'Updates an existing WordPress category (PATCH semantics). Required: `category_id`. Optional: `name`, `slug`, `description`, `parent` (set to 0 to make top-level, or another category ID to re-nest). Returns { id, name, slug }. Changing `parent` restructures the category tree immediately. Passing an empty string for `description` preserves the existing value (it is not cleared) — omit the field, or edit in wp-admin, to blank it. An empty string for `slug` is also silently ignored (the existing slug is preserved), unlike `wp_update_term`, which rejects an empty slug with an error. A call that sends no field to change (only empty values) is refused, with nothing saved.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'category_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the category to update.',
                ),
                'name' => array(
                    'type' => 'string',
                    'description' => 'The new name for the category.',
                ),
                'slug' => array(
                    'type' => 'string',
                    'description' => 'The new slug for the category.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'The new description for the category. WordPress keeps the HTML it allows in a term description, such as links and bold text.',
                ),
                'parent' => array(
                    'type' => 'integer',
                    'description' => 'The new parent category ID.',
                ),
            ),
            'required' => array(
                'category_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\Delete_Category' => array(
        'description' => 'Permanently deletes a WordPress category. Required: `category_id`. Only posts left with ZERO categories after deletion (i.e. this was their only category) are reassigned — to the category given in `reassign`, or to the default "Uncategorized" category if `reassign` is omitted. Posts that also have other categories simply lose this category assignment; they are NOT reassigned. Child categories are NOT deleted — they are reparented to the deleted category\'s parent (so a deleted top-level category\'s children become top-level, but a deleted sub-category\'s children move up to its parent, not to 0). There is no trash for categories; deletion is irreversible. Use `wp_list_categories` to find the category_id first.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'category_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the category to delete.',
                ),
                'reassign' => array(
                    'type' => 'integer',
                    'description' => 'Optional: ID of the category to reassign posts to, but ONLY for posts left with zero categories after deletion (i.e. this was their only category). Posts that also have other categories are unaffected. Defaults to "Uncategorized" if omitted. An ID that is not a category is refused before anything is deleted.',
                ),
            ),
            'required' => array(
                'category_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\List_Tags' => array(
        'description' => 'Lists WordPress tags (flat taxonomy). Optional: `search`, `per_page` (default 100), `page`, `orderby` (id/name/slug/count/include — default name), `order` (asc/desc), `hide_empty` (boolean, default false). Returns { tags: [{ id, name, slug, description, count }], total, total_pages, page, per_page }. Tags have no hierarchy; use `wp_list_categories` for hierarchical terms.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of tags per page (1-100).',
                    'default' => 100,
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
                    'description' => 'Search query to filter tags.',
                ),
                'orderby' => array(
                    'type' => 'string',
                    'description' => 'Field to order results by.',
                    'enum' => array(
                        'id',
                        'name',
                        'slug',
                        'count',
                        'include',
                    ),
                    'default' => 'name',
                ),
                'order' => array(
                    'type' => 'string',
                    'description' => 'Sort direction.',
                    'enum' => array(
                        'asc',
                        'desc',
                    ),
                    'default' => 'asc',
                ),
                'hide_empty' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to hide tags with no posts assigned. Default false.',
                    'default' => false,
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\Get_Tag' => array(
        'description' => 'Gets a single WordPress tag by ID. Returns { id, name, slug, description, count (number of posts tagged) }. Tags are flat (no parent). To look up a tag by name/slug, use `wp_list_tags` with `search` parameter.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'tag_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the tag to retrieve.',
                ),
            ),
            'required' => array(
                'tag_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\Create_Tag' => array(
        'description' => 'Creates a new WordPress tag (flat taxonomy — no hierarchy, no `parent`). Required: `name`. Optional: `slug` (auto-derived from name if omitted), `description`. Returns { id, name, slug }. Tags are unique by slug; a duplicate slug triggers an error. For hierarchical terms use `wp_create_category` instead.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'name' => array(
                    'type' => 'string',
                    'description' => 'The name for the tag.',
                ),
                'slug' => array(
                    'type' => 'string',
                    'description' => 'The slug for the tag.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'The description for the tag. WordPress keeps the HTML it allows in a term description, such as links and bold text.',
                ),
            ),
            'required' => array(
                'name',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\Update_Tag' => array(
        'description' => 'Updates an existing WordPress tag (PATCH semantics). Required: `tag_id`. Optional: `name`, `slug`, `description`. Returns { id, name, slug }. Tags have no hierarchy — `parent` is not a valid field. Changing the slug updates permalinks for the tag archive page. Passing an empty string for `description` preserves the existing value (it is not cleared) — omit the field, or edit in wp-admin, to blank it. An empty string for `slug` is also silently ignored (the existing slug is preserved), unlike `wp_update_term`, which rejects an empty slug with an error. A call that sends no field to change (only empty values) is refused, with nothing saved.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'tag_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the tag to update.',
                ),
                'name' => array(
                    'type' => 'string',
                    'description' => 'The new name for the tag.',
                ),
                'slug' => array(
                    'type' => 'string',
                    'description' => 'The new slug for the tag.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'The new description for the tag. WordPress keeps the HTML it allows in a term description, such as links and bold text.',
                ),
            ),
            'required' => array(
                'tag_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\Delete_Tag' => array(
        'description' => 'Permanently deletes a WordPress tag. Required: `tag_id`. Optional: `reassign` (ID of a tag to reassign posts to, but ONLY for posts left with zero tags after deletion — posts that also have other tags simply lose this tag assignment, they are not reassigned). Posts are untagged (the tag is removed from posts, but the posts themselves are unaffected). There is no trash for tags; deletion is irreversible. Use `wp_list_tags` to find the tag_id first.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'tag_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the tag to delete.',
                ),
                'reassign' => array(
                    'type' => 'integer',
                    'description' => 'Optional: ID of the tag to reassign posts to, but ONLY for posts left with zero tags after deletion (i.e. this was their only tag). Posts that also have other tags are unaffected. An ID that is not a tag is refused before anything is deleted.',
                ),
            ),
            'required' => array(
                'tag_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\Count_Terms' => array(
        'description' => 'Counts the terms in a taxonomy and returns the total. Required: `taxonomy` (slug). Returns { taxonomy, total }. For built-in taxonomies use \'category\' or \'post_tag\'; for WooCommerce use \'product_cat\' or \'product_tag\'; check `wp_get_taxonomies` for available slugs.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'taxonomy' => array(
                    'type' => 'string',
                    'description' => 'Taxonomy slug.',
                ),
            ),
            'required' => array(
                'taxonomy',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\Get_Term_Meta' => array(
        'description' => 'Gets meta for a term. Required: `term_id`. Optional: `key` (single key — omit to return all meta), `single` (boolean, only with `key`, default true: the first value; false: every value stored under the key, as a list). When `key` is given, returns { term_id, taxonomy, key, value }; when `key` is omitted, returns { term_id, taxonomy, meta (array of key=>values), withheld_count } — withheld_count is how many protected keys (leading underscore) were left out because reading them needs manage_options (0 when nothing was left out). Read access is governed by the taxonomy\'s `edit_terms` capability. Useful for reading per-tag/per-category SEO meta from Yoast (_yoast_wpseo_*), Rank Math (rank_math_*), AIOSEO (_aioseo_*), or WooCommerce category images / brand logos.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'term_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the term to retrieve meta for.',
                ),
                'key' => array(
                    'type' => 'string',
                    'description' => 'Optional single meta key to retrieve. Omit to return all meta.',
                ),
                'single' => array(
                    'type' => 'boolean',
                    'description' => 'Only together with `key`. true (the default when omitted): `value` is the first value stored under the key ("" when there is none). false: `value` is the list of every value stored under the key ([] when there is none). Without `key` every value of every key is returned, so sending `single` without `key` is refused.',
                ),
            ),
            'required' => array(
                'term_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\Update_Term_Meta' => array(
        'description' => 'Updates a single term meta key/value. Required: `term_id`, `key`, `value`. Optional: `value_format` (auto/plaintext/json, default auto). Returns { updated, unchanged, term_id, taxonomy, key } — `updated` is true when WordPress stored the value, `unchanged` is true when the key already held exactly this value so nothing was written; both false means WordPress did not store it, with a `notice` when a plugin answered the write as done and stored nothing. Scalars are stored as sent, backslashes included; an array or object (repeater rows, a settings blob), sent as JSON or as JSON-encoded text, is stored serialised — wp_get_term_meta returns it structured again. With value_format plaintext a string is stored exactly as sent, backslashes included, even when it looks like JSON; with json the string is decoded as JSON first (any JSON value but null). Authorization is WordPress\'s own: the per-term `edit_term` capability, and core\'s `edit_term_meta` check for that term and key — the key\'s registered auth callback plus any auth_term_meta filters, for every key (a key a plugin registered with a rule that denies is refused, administrators included); a protected key nothing has registered needs administrator privileges. A key containing a backslash is refused (WordPress removes it before it stores or matches the key). Not for Yoast SEO: Yoast keeps category and tag SEO in its own settings and never reads _yoast_wpseo_* term meta, so those keys are refused here, and the refusal names the tool that writes them. A Pods field Pods keeps outside the meta rows (a relationship or file field other than a simple list\'s, or any other field of a pod with table storage) is refused: the write would leave Pods reading the old value.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'term_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the term.',
                ),
                'key' => array(
                    'type' => 'string',
                    'description' => 'Meta key to update.',
                ),
                'value' => array(
                    'description' => 'Meta value to set: a string, number, boolean, array or object (null is refused). Scalars: for booleans use "1" / "0" (WordPress meta storage semantics). Arrays and objects — repeater rows, a settings blob — are stored serialised and wp_get_term_meta returns them structured; JSON-encoded text starting with "[" or "{" is decoded the same way. Consequence: with the default value_format a string that is itself valid JSON for an array or object cannot be stored as literal text; send value_format plaintext for that.',
                ),
                'value_format' => array(
                    'type' => 'string',
                    'description' => 'How `value` is read. auto (default): as described for `value`. plaintext: a string is stored exactly as sent, backslashes included, and never decoded; arrays and objects are refused. json: `value` is JSON text and is decoded first — any JSON value except null, so "[1]" stores an array and "\\"[1]\\"" the text [1]; invalid JSON is refused.',
                    'enum' => array(
                        'auto',
                        'plaintext',
                        'json',
                    ),
                    'default' => 'auto',
                ),
            ),
            'required' => array(
                'term_id',
                'key',
                'value',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\Replace_In_Term_Meta' => array(
        'description' => 'Search and replace a text in one meta key across the terms of a taxonomy (categories, tags, product categories, any custom taxonomy), without reading and sending each value back. Required: `taxonomy`, `key`, `search`, `replace` (may be empty). Dry run by default: it returns each term with its number of matches and before/after excerpts and writes nothing; send `dry_run` false to write. Case-sensitive, no regular expressions. Serialized arrays are replaced inside and stay valid, and the JSON-escaped form of the text (`https:\\/\\/`) is replaced too. A call takes up to 50 terms in ID order; while `more` is true, call again with `after_term_id` set to `next_after_term_id`, and do not repeat a finished call: a replacement that contains the search text would be applied twice. `expected_count` (the dry run\'s `matches_total`) refuses the call when the number has changed. A term is left as it is and listed in `skipped` with the reason when this account may not edit it or the key, the key holds several values, or its value holds a PHP object, is over 1 MB, holds JSON that would become invalid, or could not be put back by the change history, which hides credentials and cuts a text over 256 KB. Returns { changed, dry_run, taxonomy, key, matches_total, terms: [{ term_id, name, matches, samples }], skipped, failed, more, next_after_term_id, notice }.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'taxonomy' => array(
                    'type' => 'string',
                    'description' => 'The taxonomy whose terms are searched, e.g. category, post_tag or product_cat.',
                ),
                'key' => array(
                    'type' => 'string',
                    'description' => 'The meta key whose values are changed. Every other key is left alone.',
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Text to find, byte for byte and case-sensitive. At most 500 bytes.',
                ),
                'replace' => array(
                    'type' => 'string',
                    'description' => 'Replacement text. An empty string deletes each match.',
                ),
                'dry_run' => array(
                    'type' => 'boolean',
                    'description' => 'Default true: report what would change and write nothing. false writes.',
                    'default' => true,
                ),
                'term_ids' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'description' => 'Only these terms of the taxonomy, at most 50. Default: every term.',
                ),
                'expected_count' => array(
                    'type' => 'integer',
                    'description' => 'The matches this call must find in the terms it can change. Any other number is refused before anything is written.',
                ),
                'after_term_id' => array(
                    'type' => 'integer',
                    'description' => 'Go on after this term: the previous call\'s `next_after_term_id`.',
                ),
            ),
            'required' => array(
                'taxonomy',
                'key',
                'search',
                'replace',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\Delete_Term_Meta' => array(
        'description' => 'Deletes a term meta key. Required: `term_id`, `key`. Optional: `value` — if provided, deletes only rows matching that value; omit to remove ALL rows for the key. Returns { deleted: bool, term_id, taxonomy, key, value_provided: bool }. If a plugin stops the delete (a `delete_term_metadata` filter returning true, which makes WordPress answer true and keep the rows), the call is an error. Authorization is WordPress\'s own: the per-term `edit_term` capability, and core\'s `delete_term_meta` check for that term and key — the key\'s registered auth callback plus any auth_term_meta filters, for every key (a key a plugin registered with a rule that denies is refused, administrators included); a protected key nothing has registered needs administrator privileges. A key containing a backslash is refused (WordPress removes it before it stores or matches the key). A Pods field Pods keeps outside the meta rows (a relationship or file field other than a simple list\'s, or any other field of a pod with table storage) is refused: deleting the rows would leave Pods reading the old value.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'term_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the term.',
                ),
                'key' => array(
                    'type' => 'string',
                    'description' => 'Meta key to delete.',
                ),
                'value' => array(
                    'type' => 'string',
                    'description' => 'If provided, only rows matching this value are deleted. Omit to remove all rows for the key. For booleans use "1" / "0" (WordPress meta storage semantics); numbers are also accepted as strings. WordPress removes backslashes before it matches (`C:\\dir` matches a stored `C:dir`), so a value of one backslash is refused: it would read as empty. Caution: a value another plugin wrote as a native false is stored as an empty string, so "0" will not match it — and passing an empty string here deletes EVERY row for the key, not just the empty-valued one.',
                ),
            ),
            'required' => array(
                'term_id',
                'key',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\Get_Term' => array(
        'description' => 'Gets a single term from any taxonomy. Required: `term_id`, `taxonomy` (the taxonomy slug, e.g. category, post_tag, product_cat, product_brand). Returns { id, name, slug, description, parent, count, taxonomy, term_group, term_taxonomy_id, filter, url } — every field of the WordPress term object, plus `url`, the term\'s archive link (null when WordPress cannot build one). Capability resolved dynamically per taxonomy via cap->assign_terms. Use this for custom taxonomies that the category/tag-specific tools cannot reach.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'term_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the term to retrieve.',
                ),
                'taxonomy' => array(
                    'type' => 'string',
                    'description' => 'The taxonomy slug (e.g. category, post_tag, product_cat).',
                ),
            ),
            'required' => array(
                'term_id',
                'taxonomy',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\Create_Term' => array(
        'description' => 'Creates a new term in any taxonomy exposed in the REST API (show_in_rest), or one hidden from it that has an admin screen (`wp_get_taxonomies` marks it `rest_api: false`); WooCommerce attribute taxonomies (pa_*) are not. Required: `name`, `taxonomy` (e.g. category, post_tag, product_cat). Optional: `slug` (auto-derived from name if omitted), `description`, `parent` (for hierarchical taxonomies; 0 = top-level). Returns { id, name, slug, description, parent, count, taxonomy }. Capability resolved dynamically via the taxonomy\'s cap->edit_terms (e.g. manage_categories for category, manage_product_terms for product_cat). Writes through the taxonomy\'s own REST route, so a taxonomy registered under a custom `rest_namespace` works too.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'name' => array(
                    'type' => 'string',
                    'description' => 'The name for the term.',
                ),
                'taxonomy' => array(
                    'type' => 'string',
                    'description' => 'The taxonomy slug (e.g. category, post_tag, product_cat).',
                ),
                'slug' => array(
                    'type' => 'string',
                    'description' => 'Optional slug (auto-derived from name if omitted).',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'Optional term description.',
                ),
                'parent' => array(
                    'type' => 'integer',
                    'description' => 'Optional parent term ID (hierarchical taxonomies only).',
                ),
            ),
            'required' => array(
                'name',
                'taxonomy',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\Update_Term' => array(
        'description' => 'Updates a term in any taxonomy exposed in the REST API (show_in_rest), or one hidden from it that has an admin screen (`wp_get_taxonomies` marks it `rest_api: false`); WooCommerce attribute taxonomies (pa_*) are not. Required: `term_id`, `taxonomy`. Optional updateable fields: `name`, `slug`, `description`, `parent`, `clear_description` (boolean, default false: true empties the description). Returns { id, name, slug, description, parent, count, taxonomy, changed } — `changed` is false when the term already had every value sent, so nothing changed. Capability resolved dynamically via taxonomy cap->edit_terms. Passing an empty string for `description` preserves the existing value (it is not cleared) — use `clear_description: true` to blank it. Pass `parent` as `0` (or `null`) to clear the parent and move the term to the top level. Writes through the taxonomy\'s own REST route, so a taxonomy registered under a custom `rest_namespace` works too.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'term_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the term to update.',
                ),
                'taxonomy' => array(
                    'type' => 'string',
                    'description' => 'The taxonomy slug.',
                ),
                'name' => array(
                    'type' => 'string',
                    'description' => 'New name for the term.',
                ),
                'slug' => array(
                    'type' => 'string',
                    'description' => 'New slug for the term.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'New description.',
                ),
                'parent' => array(
                    'type' => 'integer',
                    'description' => 'New parent term ID. Pass 0 to clear the parent, moving the term to the top level.',
                ),
                'clear_description' => array(
                    'type' => 'boolean',
                    'description' => 'true: set the description to empty (an empty `description` string keeps the current one). Cannot be combined with a non-empty `description`. Default false.',
                    'default' => false,
                ),
            ),
            'required' => array(
                'term_id',
                'taxonomy',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\Delete_Term' => array(
        'description' => 'Deletes a term from any taxonomy exposed in the REST API (show_in_rest), or one hidden from it that has an admin screen (`wp_get_taxonomies` marks it `rest_api: false`); WooCommerce attribute taxonomies (pa_*) are not. Required: `term_id`, `taxonomy`. Returns { deleted: true, term_id, taxonomy }. Capability resolved dynamically via taxonomy cap->delete_terms. Note: deleting a term removes the term-object relationships but does not delete the related posts. Deletes through the taxonomy\'s own REST route, so a taxonomy registered under a custom `rest_namespace` works too. If the term still exists after WordPress answers (a plugin or theme answered the request in its place), the call is an error.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'term_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the term to delete.',
                ),
                'taxonomy' => array(
                    'type' => 'string',
                    'description' => 'The taxonomy slug.',
                ),
            ),
            'required' => array(
                'term_id',
                'taxonomy',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Taxonomy\\List_Terms' => array(
        'description' => 'Lists terms of ANY taxonomy exposed in the REST API, or one hidden from it that has an admin screen (`wp_get_taxonomies` marks it `rest_api: false`) — media folders such as `mlo-category`, product categories and brands (product_cat, product_brand), ACF or other custom taxonomies, as well as category and post_tag. Use `wp_get_taxonomies` to discover the taxonomy slugs. Required: `taxonomy` (the taxonomy slug). Optional: `search`, `parent` (filter by parent ID; use 0 for top-level only), `per_page` (default 100), `page`, `orderby` (id/term_id/name/slug/count/include/term_group/description/parent/term_taxonomy_id/none/meta_value/meta_value_num — default name), `order` (asc/desc), `hide_empty` (boolean, default false), and the get_terms() filters `include` / `exclude` / `exclude_tree` / `term_taxonomy_id` (arrays of IDs), `slug` / `name` (arrays of exact values), `child_of` (every descendant of a term), `childless` (boolean), `name__like` / `description__like` (substring), `pad_counts` (boolean: add descendants\' counts to each parent\'s count), `meta_key` with optional `meta_value` and `meta_compare` (needs the taxonomy\'s edit_terms capability, the one reading term meta needs; a protected key, starting with an underscore, also needs manage_options), `include_url` (boolean, default false). Returns { taxonomy, terms: [{ id, name, slug, description, parent, count, term_taxonomy_id, term_group, url (only with include_url) }], total, total_pages, page, per_page }. Reads through the taxonomy\'s own REST route — its `rest_namespace` (default wp/v2) and `rest_base` — so a taxonomy registered under a custom namespace is reached too. Capability resolved dynamically per taxonomy via cap->assign_terms.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'taxonomy' => array(
                    'type' => 'string',
                    'description' => 'The taxonomy slug (e.g. category, post_tag, product_cat, mlo-category). Use wp_get_taxonomies to list the available slugs.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of terms per page (1-100).',
                    'default' => 100,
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
                    'description' => 'Search query to filter terms.',
                ),
                'parent' => array(
                    'type' => 'integer',
                    'description' => 'Parent term ID to filter by (hierarchical taxonomies only; 0 for top-level terms).',
                ),
                'hide_empty' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to hide terms with no objects assigned.',
                    'default' => false,
                ),
                'orderby' => array(
                    'type' => 'string',
                    'description' => 'Field to order results by. term_id is the same as id; include keeps the order of `include`; none leaves the database order; meta_value and meta_value_num (numeric) sort by the value of `meta_key`, which they require.',
                    'enum' => array(
                        'id',
                        'name',
                        'slug',
                        'count',
                        'include',
                        'term_id',
                        'term_group',
                        'description',
                        'parent',
                        'term_taxonomy_id',
                        'none',
                        'meta_value',
                        'meta_value_num',
                    ),
                    'default' => 'name',
                ),
                'order' => array(
                    'type' => 'string',
                    'description' => 'Sort direction.',
                    'enum' => array(
                        'asc',
                        'desc',
                    ),
                    'default' => 'asc',
                ),
                'include' => array(
                    'type' => 'array',
                    'description' => 'Only these term IDs. WordPress ignores exclude and exclude_tree when include is given, so they cannot be combined.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
                'exclude' => array(
                    'type' => 'array',
                    'description' => 'Leave out these term IDs.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
                'exclude_tree' => array(
                    'type' => 'array',
                    'description' => 'Leave out these term IDs and every descendant of each.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
                'term_taxonomy_id' => array(
                    'type' => 'array',
                    'description' => 'Only terms with these term_taxonomy_id values.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
                'slug' => array(
                    'type' => 'array',
                    'description' => 'Only terms with one of these slugs.',
                    'items' => array(
                        'type' => 'string',
                    ),
                ),
                'name' => array(
                    'type' => 'array',
                    'description' => 'Only terms with one of these names (the whole name, not a part of it; see name__like for that).',
                    'items' => array(
                        'type' => 'string',
                    ),
                ),
                'child_of' => array(
                    'type' => 'integer',
                    'description' => 'Only descendants (children, grandchildren and so on) of this term ID. Hierarchical taxonomies only; cannot be combined with a parent above 0, which WordPress lets override it. total and total_pages then count the descendants (counted separately, since WordPress\'s own total ignores child_of).',
                ),
                'childless' => array(
                    'type' => 'boolean',
                    'description' => 'true: only terms that have no children.',
                ),
                'name__like' => array(
                    'type' => 'string',
                    'description' => 'Only terms whose name contains this text.',
                ),
                'description__like' => array(
                    'type' => 'string',
                    'description' => 'Only terms whose description contains this text.',
                ),
                'pad_counts' => array(
                    'type' => 'boolean',
                    'description' => 'true: each term\'s count also includes the objects of its descendants. Hierarchical taxonomies only (a flat taxonomy has no descendants).',
                ),
                'meta_key' => array(
                    'type' => 'string',
                    'description' => 'Only terms that have this term meta key (in plain printable ASCII, no spaces). Needs the taxonomy\'s edit_terms capability, the one reading term meta needs; a protected key (starting with an underscore) also needs manage_options. Also the key orderby meta_value / meta_value_num sorts by.',
                ),
                'meta_value' => array(
                    'type' => 'string',
                    'description' => 'With meta_key: only terms whose value for that key matches (see meta_compare). Requires meta_key; must not be empty (to match any value use meta_compare EXISTS).',
                ),
                'meta_compare' => array(
                    'type' => 'string',
                    'description' => 'With meta_key: how meta_value is compared. Default "=". IN and NOT IN take a comma-separated meta_value, BETWEEN and NOT BETWEEN exactly two comma-separated values; EXISTS and NOT EXISTS need no meta_value.',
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
                'include_url' => array(
                    'type' => 'boolean',
                    'description' => 'true: add each term\'s archive URL as `url`. Default false.',
                    'default' => false,
                ),
            ),
            'required' => array(
                'taxonomy',
            ),
        ),
    ),
);
