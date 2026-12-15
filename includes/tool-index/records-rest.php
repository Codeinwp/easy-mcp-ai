<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Rest\\Rest_Routes' => array(
        'name' => 'wp_rest_routes',
        'category' => 'rest',
        'annotations' => array(
            'title' => 'Rest Routes',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Rest\\Rest_Read' => array(
        'name' => 'wp_rest_read',
        'category' => 'rest',
        'annotations' => array(
            'title' => 'Rest Read',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Rest\\Rest_Write' => array(
        'name' => 'wp_rest_write',
        'category' => 'rest',
        'annotations' => array(
            'title' => 'Rest Write',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
        'unless' => array(
            'vendor_blocks',
        ),
    ),
    'Easy_MCP_AI\\Tools\\Rest\\Rest_Delete' => array(
        'name' => 'wp_rest_delete',
        'category' => 'rest',
        'annotations' => array(
            'title' => 'Rest Delete',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => true,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
);
