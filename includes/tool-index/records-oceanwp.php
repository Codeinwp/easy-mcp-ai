<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\OceanWP\\Get_Page_Settings' => array(
        'name' => 'wp_oceanwp_get_page_settings',
        'category' => 'oceanwp',
        'annotations' => array(
            'title' => 'OceanWP: Get Page Settings',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\OceanWP\\Update_Page_Settings' => array(
        'name' => 'wp_oceanwp_update_page_settings',
        'category' => 'oceanwp',
        'annotations' => array(
            'title' => 'OceanWP: Update Page Settings',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\OceanWP\\Get_Modules' => array(
        'name' => 'wp_oceanwp_get_modules',
        'category' => 'oceanwp',
        'annotations' => array(
            'title' => 'OceanWP: Get Modules',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\OceanWP\\Update_Modules' => array(
        'name' => 'wp_oceanwp_update_modules',
        'category' => 'oceanwp',
        'annotations' => array(
            'title' => 'OceanWP: Update Modules',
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
);
