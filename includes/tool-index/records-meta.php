<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Meta\\Get_Post_Meta' => array(
        'name' => 'wp_get_post_meta',
        'category' => 'meta',
        'annotations' => array(
            'title' => 'Get Post Meta',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Meta\\Update_Post_Meta' => array(
        'name' => 'wp_update_post_meta',
        'category' => 'meta',
        'annotations' => array(
            'title' => 'Update Post Meta',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Meta\\Delete_Post_Meta' => array(
        'name' => 'wp_delete_post_meta',
        'category' => 'meta',
        'annotations' => array(
            'title' => 'Delete Post Meta',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
);
