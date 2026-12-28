<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Newsletter\\List_Newsletters' => array(
        'name' => 'wp_newsletter_list_newsletters',
        'category' => 'newsletter',
        'annotations' => array(
            'title' => 'Newsletter: List Newsletters',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Newsletter\\Get_Newsletter' => array(
        'name' => 'wp_newsletter_get_newsletter',
        'category' => 'newsletter',
        'annotations' => array(
            'title' => 'Newsletter: Get Newsletter',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Newsletter\\List_Lists' => array(
        'name' => 'wp_newsletter_list_lists',
        'category' => 'newsletter',
        'annotations' => array(
            'title' => 'Newsletter: List Lists',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Newsletter\\Create_Draft' => array(
        'name' => 'wp_newsletter_create_draft',
        'category' => 'newsletter',
        'annotations' => array(
            'title' => 'Newsletter: Create Draft',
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
    'Easy_MCP_AI\\Tools\\Newsletter\\Update_Draft' => array(
        'name' => 'wp_newsletter_update_draft',
        'category' => 'newsletter',
        'annotations' => array(
            'title' => 'Newsletter: Update Draft',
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
    'Easy_MCP_AI\\Tools\\Newsletter\\Duplicate_Newsletter' => array(
        'name' => 'wp_newsletter_duplicate_newsletter',
        'category' => 'newsletter',
        'annotations' => array(
            'title' => 'Newsletter: Duplicate Newsletter',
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
    'Easy_MCP_AI\\Tools\\Newsletter\\Send_Test' => array(
        'name' => 'wp_newsletter_send_test',
        'category' => 'newsletter',
        'annotations' => array(
            'title' => 'Newsletter: Send Test',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
);
