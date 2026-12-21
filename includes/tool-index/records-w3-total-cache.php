<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\W3_Total_Cache\\Get_Settings' => array(
        'name' => 'wp_w3tc_get_settings',
        'category' => 'w3-total-cache',
        'annotations' => array(
            'title' => 'W3 Total Cache: Get Settings',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\W3_Total_Cache\\Update_Settings' => array(
        'name' => 'wp_w3tc_update_settings',
        'category' => 'w3-total-cache',
        'annotations' => array(
            'title' => 'W3 Total Cache: Update Settings',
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
