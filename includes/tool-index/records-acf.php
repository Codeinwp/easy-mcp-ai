<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\ACF\\Get_Fields' => array(
        'name' => 'wp_acf_get_fields',
        'category' => 'acf',
        'annotations' => array(
            'title' => 'ACF: Get Fields',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\ACF\\Update_Fields' => array(
        'name' => 'wp_acf_update_fields',
        'category' => 'acf',
        'annotations' => array(
            'title' => 'ACF: Update Fields',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\ACF\\Get_User_Fields' => array(
        'name' => 'wp_acf_get_user_fields',
        'category' => 'acf',
        'annotations' => array(
            'title' => 'ACF: Get User Fields',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_users',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\ACF\\Update_User_Fields' => array(
        'name' => 'wp_acf_update_user_fields',
        'category' => 'acf',
        'annotations' => array(
            'title' => 'ACF: Update User Fields',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_users',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\ACF\\Get_Term_Fields' => array(
        'name' => 'wp_acf_get_term_fields',
        'category' => 'acf',
        'annotations' => array(
            'title' => 'ACF: Get Term Fields',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_categories',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\ACF\\Update_Term_Fields' => array(
        'name' => 'wp_acf_update_term_fields',
        'category' => 'acf',
        'annotations' => array(
            'title' => 'ACF: Update Term Fields',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\ACF\\List_Field_Groups' => array(
        'name' => 'wp_acf_list_field_groups',
        'category' => 'acf',
        'annotations' => array(
            'title' => 'ACF: List Field Groups',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => false,
    ),
);
