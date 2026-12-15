<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Themes\\List_Themes' => array(
        'name' => 'wp_list_themes',
        'category' => 'themes',
        'annotations' => array(
            'title' => 'List Themes',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'switch_themes',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Themes\\Get_Active_Theme' => array(
        'name' => 'wp_get_active_theme',
        'category' => 'themes',
        'annotations' => array(
            'title' => 'Get Active Theme',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'switch_themes',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Themes\\Switch_Theme' => array(
        'name' => 'wp_switch_theme',
        'category' => 'themes',
        'annotations' => array(
            'title' => 'Switch Theme',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'switch_themes',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Themes\\Update_Theme' => array(
        'name' => 'wp_update_theme',
        'category' => 'themes',
        'annotations' => array(
            'title' => 'Update Theme',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'update_themes',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Themes\\Install_Theme' => array(
        'name' => 'wp_install_theme',
        'category' => 'themes',
        'annotations' => array(
            'title' => 'Install Theme',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => true,
        ),
        'default_off' => true,
        'capability' => 'install_themes',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Themes\\Delete_Theme' => array(
        'name' => 'wp_delete_theme',
        'category' => 'themes',
        'annotations' => array(
            'title' => 'Delete Theme',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => true,
        'capability' => 'delete_themes',
        'requires' => array(),
        'static' => true,
    ),
);
