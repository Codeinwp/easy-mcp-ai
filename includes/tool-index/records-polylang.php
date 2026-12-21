<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Polylang\\Get_Settings' => array(
        'name' => 'wp_polylang_get_settings',
        'category' => 'polylang',
        'annotations' => array(
            'title' => 'Polylang: Get Settings',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Polylang\\Update_Settings' => array(
        'name' => 'wp_polylang_update_settings',
        'category' => 'polylang',
        'annotations' => array(
            'title' => 'Polylang: Update Settings',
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
    'Easy_MCP_AI\\Tools\\Polylang\\Add_Language' => array(
        'name' => 'wp_polylang_add_language',
        'category' => 'polylang',
        'annotations' => array(
            'title' => 'Polylang: Add Language',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Polylang\\Update_Language' => array(
        'name' => 'wp_polylang_update_language',
        'category' => 'polylang',
        'annotations' => array(
            'title' => 'Polylang: Update Language',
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
    'Easy_MCP_AI\\Tools\\Polylang\\Delete_Language' => array(
        'name' => 'wp_polylang_delete_language',
        'category' => 'polylang',
        'annotations' => array(
            'title' => 'Polylang: Delete Language',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Polylang\\Set_Missing_Languages' => array(
        'name' => 'wp_polylang_set_missing_languages',
        'category' => 'polylang',
        'annotations' => array(
            'title' => 'Polylang: Set Missing Languages',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
);
