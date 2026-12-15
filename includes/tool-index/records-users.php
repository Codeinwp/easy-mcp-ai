<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Users\\List_Users' => array(
        'name' => 'wp_list_users',
        'category' => 'users',
        'annotations' => array(
            'title' => 'List Users',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'list_users',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Users\\Get_User' => array(
        'name' => 'wp_get_user',
        'category' => 'users',
        'annotations' => array(
            'title' => 'Get User',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'list_users',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Users\\Create_User' => array(
        'name' => 'wp_create_user',
        'category' => 'users',
        'annotations' => array(
            'title' => 'Create User',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'create_users',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Users\\Update_User' => array(
        'name' => 'wp_update_user',
        'category' => 'users',
        'annotations' => array(
            'title' => 'Update User',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_users',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Users\\Delete_User' => array(
        'name' => 'wp_delete_user',
        'category' => 'users',
        'annotations' => array(
            'title' => 'Delete User',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'delete_users',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Users\\Get_User_Meta' => array(
        'name' => 'wp_get_user_meta',
        'category' => 'users',
        'annotations' => array(
            'title' => 'Get User Meta',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Users\\Update_User_Meta' => array(
        'name' => 'wp_update_user_meta',
        'category' => 'users',
        'annotations' => array(
            'title' => 'Update User Meta',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Users\\Delete_User_Meta' => array(
        'name' => 'wp_delete_user_meta',
        'category' => 'users',
        'annotations' => array(
            'title' => 'Delete User Meta',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
);
