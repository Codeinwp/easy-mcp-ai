<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Builders\\Get_Page_Layout' => array(
        'name' => 'wp_get_page_layout',
        'category' => 'builders',
        'annotations' => array(
            'title' => 'Get Page Layout',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Builders\\List_Layout_Elements' => array(
        'name' => 'wp_list_layout_elements',
        'category' => 'builders',
        'annotations' => array(
            'title' => 'List Layout Elements',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Builders\\Update_Page_Layout' => array(
        'name' => 'wp_update_page_layout',
        'category' => 'builders',
        'annotations' => array(
            'title' => 'Update Page Layout',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Builders\\Get_Elementor_Addon_Modules' => array(
        'name' => 'wp_get_elementor_addon_modules',
        'category' => 'builders',
        'annotations' => array(
            'title' => 'Get Elementor Addon Modules',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Builders\\Update_Elementor_Addon_Modules' => array(
        'name' => 'wp_update_elementor_addon_modules',
        'category' => 'builders',
        'annotations' => array(
            'title' => 'Update Elementor Addon Modules',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Builders\\List_Elementor_Addon_Templates' => array(
        'name' => 'wp_list_elementor_addon_templates',
        'category' => 'builders',
        'annotations' => array(
            'title' => 'List Elementor Addon Templates',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
);
