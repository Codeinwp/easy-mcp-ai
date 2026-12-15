<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Styles\\Get_Global_Styles' => array(
        'name' => 'wp_get_global_styles',
        'category' => 'styles',
        'annotations' => array(
            'title' => 'Get Global Styles',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_theme_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Styles\\Update_Global_Styles' => array(
        'name' => 'wp_update_global_styles',
        'category' => 'styles',
        'annotations' => array(
            'title' => 'Update Global Styles',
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
