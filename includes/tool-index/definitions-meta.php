<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Meta\\Get_Post_Meta' => array(
        'description' => 'Gets REST-API-visible meta fields for a post. Only meta fields registered with show_in_rest are returned. Optional `key` parameter filters to a single meta key and returns { post_id, key, value }, with a `notice` when the key is not in the REST meta; omit it to receive all meta. Optional `post_type` (REST base, default `posts`) lets this tool also operate on pages or any custom post type, not just posts, including one without "custom-fields" support and one hidden from the REST API that the CPT tools open (by its slug).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post to retrieve meta for.',
                ),
                'post_type' => array(
                    'type' => 'string',
                    'description' => 'The REST base for the post type (e.g. posts, pages). Default: posts. A post_type slug is also accepted.',
                    'default' => 'posts',
                ),
                'key' => array(
                    'type' => 'string',
                    'description' => 'Optional single meta key to retrieve. Omit to return all meta.',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Meta\\Delete_Post_Meta' => array(
        'description' => 'Deletes post meta for a given post. Required: `post_id`, `key`. Optional: `value` — if provided, deletes only matching rows; omit to remove ALL rows for the key. Optional `exact_key` (boolean, default false): when true the key is matched exactly as stored, byte for byte; by default it is cleaned first (surrounding whitespace, tags and %xx sequences removed). Returns { deleted: bool, post_id, key, value_provided: bool } — deleted is false when no row matched. If a plugin stops the delete (a `delete_post_metadata` filter returning true, which makes WordPress answer true and keep the rows), the call is an error. Authorization is WordPress\'s own: `edit_post` on the post, then core\'s meta capability for deleting that key on that post — for a protected key (leading underscore) the key\'s registered auth callback plus any auth_post_meta filters decide; a protected key nothing has registered needs administrator privileges (manage_options). A key that an enabled SEO plugin integration exposes (Rank Math, Yoast, SEOPress, The SEO Framework) is refused when that plugin restricts the field for your role, as writing it through wp_update_post_meta would be. A Pods field Pods keeps outside the meta rows (a relationship or file field other than a simple list\'s, or any other field of a pod with table storage) is refused: deleting the rows would leave Pods reading the old value.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post.',
                ),
                'key' => array(
                    'type' => 'string',
                    'description' => 'The meta key to delete.',
                ),
                'value' => array(
                    'type' => 'string',
                    'description' => 'Optional. If provided, deletes only meta rows matching this value. For booleans use "1" / "0" (WordPress meta storage semantics); numbers are also accepted as strings. WordPress removes backslashes before it matches (`C:\\dir` matches a stored `C:dir`), so a value of one backslash is refused: it would read as empty. Caution: a value another plugin wrote as a native false is stored as an empty string, so "0" will not match it — and passing an empty string here deletes EVERY row for the key, not just the empty-valued one.',
                ),
                'exact_key' => array(
                    'type' => 'boolean',
                    'description' => 'When true, key is matched exactly as stored (spaces, backslashes, % sequences and all). Default false: key is cleaned with sanitize_text_field() first, which trims it and strips tags and %xx sequences, so such a key cannot be reached.',
                    'default' => false,
                ),
            ),
            'required' => array(
                'post_id',
                'key',
            ),
        ),
    ),
);
