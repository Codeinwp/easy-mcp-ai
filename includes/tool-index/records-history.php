<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\History\\History_List' => array(
        'name' => 'wp_history_list',
        'category' => 'history',
        'annotations' => array(
            'title' => 'History List',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\History\\History_Get' => array(
        'name' => 'wp_history_get',
        'category' => 'history',
        'annotations' => array(
            'title' => 'History Get',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\History\\History_Diff' => array(
        'name' => 'wp_history_diff',
        'category' => 'history',
        'annotations' => array(
            'title' => 'History Diff',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\History\\History_Apply' => array(
        'name' => 'wp_history_apply',
        'category' => 'history',
        'annotations' => array(
            'title' => 'History Apply',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
);
