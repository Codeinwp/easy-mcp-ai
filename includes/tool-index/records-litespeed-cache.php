<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\LiteSpeed_Cache\\Get_Settings' => array(
        'name' => 'wp_litespeed_get_settings',
        'category' => 'litespeed-cache',
        'annotations' => array(
            'title' => 'LiteSpeed Cache: Get Settings',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\LiteSpeed_Cache\\Update_Settings' => array(
        'name' => 'wp_litespeed_update_settings',
        'category' => 'litespeed-cache',
        'annotations' => array(
            'title' => 'LiteSpeed Cache: Update Settings',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
);
