<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Site\\Get_Site_Settings' => array(
        'name' => 'wp_get_site_settings',
        'category' => 'site',
        'annotations' => array(
            'title' => 'Get Site Settings',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Site\\Update_Site_Settings' => array(
        'name' => 'wp_update_site_settings',
        'category' => 'site',
        'annotations' => array(
            'title' => 'Update Site Settings',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Site\\Get_Post_Types' => array(
        'name' => 'wp_get_post_types',
        'category' => 'site',
        'annotations' => array(
            'title' => 'Get Post Types',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Site\\Get_Taxonomies' => array(
        'name' => 'wp_get_taxonomies',
        'category' => 'site',
        'annotations' => array(
            'title' => 'Get Taxonomies',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Site\\Get_Post_Statuses' => array(
        'name' => 'wp_get_post_statuses',
        'category' => 'site',
        'annotations' => array(
            'title' => 'Get Post Statuses',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Site\\List_Disabled_Tools' => array(
        'name' => 'wp_list_disabled_tools',
        'category' => 'site',
        'annotations' => array(
            'title' => 'List Disabled Tools',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Site\\Read_Result' => array(
        'name' => 'wp_read_result',
        'category' => 'site',
        'annotations' => array(
            'title' => 'Read Result',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
);
