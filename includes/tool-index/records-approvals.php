<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Approvals\\Approve_Operation' => array(
        'name' => 'wp_approve_operation',
        'category' => 'approvals',
        'annotations' => array(
            'title' => 'Approve Operation',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Approvals\\Deny_Operation' => array(
        'name' => 'wp_deny_operation',
        'category' => 'approvals',
        'annotations' => array(
            'title' => 'Deny Operation',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
);
