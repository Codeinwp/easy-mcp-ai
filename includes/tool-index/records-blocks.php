<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Blocks\\List_Blocks' => array(
        'name' => 'wp_list_blocks',
        'category' => 'blocks',
        'annotations' => array(
            'title' => 'List Blocks',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Blocks\\Get_Block' => array(
        'name' => 'wp_get_block',
        'category' => 'blocks',
        'annotations' => array(
            'title' => 'Get Block',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Blocks\\Create_Block' => array(
        'name' => 'wp_create_block',
        'category' => 'blocks',
        'annotations' => array(
            'title' => 'Create Block',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'publish_posts',
        'requires' => array(),
        'static' => true,
        'unless' => array(
            'vendor_blocks',
        ),
    ),
    'Easy_MCP_AI\\Tools\\Blocks\\Update_Block' => array(
        'name' => 'wp_update_block',
        'category' => 'blocks',
        'annotations' => array(
            'title' => 'Update Block',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
        'unless' => array(
            'vendor_blocks',
        ),
    ),
    'Easy_MCP_AI\\Tools\\Blocks\\Delete_Block' => array(
        'name' => 'wp_delete_block',
        'category' => 'blocks',
        'annotations' => array(
            'title' => 'Delete Block',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'delete_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Blocks\\List_Patterns' => array(
        'name' => 'wp_list_patterns',
        'category' => 'blocks',
        'annotations' => array(
            'title' => 'List Patterns',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Blocks\\Get_Post_Blocks' => array(
        'name' => 'wp_get_post_blocks',
        'category' => 'blocks',
        'annotations' => array(
            'title' => 'Get Post Blocks',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Blocks\\Update_Post_Blocks' => array(
        'name' => 'wp_update_post_blocks',
        'category' => 'blocks',
        'annotations' => array(
            'title' => 'Update Post Blocks',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
        'unless' => array(
            'vendor_blocks',
        ),
    ),
    'Easy_MCP_AI\\Tools\\Blocks\\List_Block_Types' => array(
        'name' => 'wp_list_block_types',
        'category' => 'blocks',
        'annotations' => array(
            'title' => 'List Block Types',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
);
