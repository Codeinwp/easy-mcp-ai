<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Appearance\\Get_Theme_Mods' => array(
        'name' => 'wp_get_theme_mods',
        'category' => 'appearance',
        'annotations' => array(
            'title' => 'Get Theme Mods',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_theme_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Appearance\\Update_Theme_Mod' => array(
        'name' => 'wp_update_theme_mod',
        'category' => 'appearance',
        'annotations' => array(
            'title' => 'Update Theme Mod',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_theme_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Appearance\\Delete_Theme_Mod' => array(
        'name' => 'wp_delete_theme_mod',
        'category' => 'appearance',
        'annotations' => array(
            'title' => 'Delete Theme Mod',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_theme_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Appearance\\Get_Custom_Css' => array(
        'name' => 'wp_get_custom_css',
        'category' => 'appearance',
        'annotations' => array(
            'title' => 'Get Custom Css',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_theme_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Appearance\\Update_Custom_Css' => array(
        'name' => 'wp_update_custom_css',
        'category' => 'appearance',
        'annotations' => array(
            'title' => 'Update Custom Css',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_css',
        'requires' => array(),
        'static' => true,
    ),
);
