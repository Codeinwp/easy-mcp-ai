<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Divi\\Get_Theme_Options' => array(
        'name' => 'wp_divi_get_theme_options',
        'category' => 'divi',
        'annotations' => array(
            'title' => 'Divi: Get Theme Options',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_theme_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Divi\\Update_Theme_Options' => array(
        'name' => 'wp_divi_update_theme_options',
        'category' => 'divi',
        'annotations' => array(
            'title' => 'Divi: Update Theme Options',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_theme_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Divi\\List_Theme_Builder' => array(
        'name' => 'wp_divi_list_theme_builder',
        'category' => 'divi',
        'annotations' => array(
            'title' => 'Divi: List Theme Builder',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_others_posts',
        'requires' => array(),
        'static' => true,
    ),
);
