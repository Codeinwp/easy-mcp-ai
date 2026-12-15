<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Widgets\\List_Sidebars' => array(
        'name' => 'wp_list_sidebars',
        'category' => 'widgets',
        'annotations' => array(
            'title' => 'List Sidebars',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_theme_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Widgets\\List_Widgets' => array(
        'name' => 'wp_list_widgets',
        'category' => 'widgets',
        'annotations' => array(
            'title' => 'List Widgets',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_theme_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Widgets\\Get_Widget' => array(
        'name' => 'wp_get_widget',
        'category' => 'widgets',
        'annotations' => array(
            'title' => 'Get Widget',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_theme_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Widgets\\List_Widget_Types' => array(
        'name' => 'wp_list_widget_types',
        'category' => 'widgets',
        'annotations' => array(
            'title' => 'List Widget Types',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_theme_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Widgets\\Create_Widget' => array(
        'name' => 'wp_create_widget',
        'category' => 'widgets',
        'annotations' => array(
            'title' => 'Create Widget',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_theme_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Widgets\\Update_Widget' => array(
        'name' => 'wp_update_widget',
        'category' => 'widgets',
        'annotations' => array(
            'title' => 'Update Widget',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_theme_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Widgets\\Delete_Widget' => array(
        'name' => 'wp_delete_widget',
        'category' => 'widgets',
        'annotations' => array(
            'title' => 'Delete Widget',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_theme_options',
        'requires' => array(),
        'static' => true,
    ),
);
