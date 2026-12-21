<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Link_Whisper\\List_Autolink_Rules' => array(
        'name' => 'wp_linkwhisper_list_autolink_rules',
        'category' => 'link-whisper',
        'annotations' => array(
            'title' => 'Link Whisper: List Autolink Rules',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Link_Whisper\\Get_Autolink_Rule' => array(
        'name' => 'wp_linkwhisper_get_autolink_rule',
        'category' => 'link-whisper',
        'annotations' => array(
            'title' => 'Link Whisper: Get Autolink Rule',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Link_Whisper\\Create_Autolink_Rules' => array(
        'name' => 'wp_linkwhisper_create_autolink_rules',
        'category' => 'link-whisper',
        'annotations' => array(
            'title' => 'Link Whisper: Create Autolink Rules',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Link_Whisper\\Update_Autolink_Rules' => array(
        'name' => 'wp_linkwhisper_update_autolink_rules',
        'category' => 'link-whisper',
        'annotations' => array(
            'title' => 'Link Whisper: Update Autolink Rules',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Link_Whisper\\Delete_Autolink_Rules' => array(
        'name' => 'wp_linkwhisper_delete_autolink_rules',
        'category' => 'link-whisper',
        'annotations' => array(
            'title' => 'Link Whisper: Delete Autolink Rules',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Link_Whisper\\Run_Autolink_Rules' => array(
        'name' => 'wp_linkwhisper_run_autolink_rules',
        'category' => 'link-whisper',
        'annotations' => array(
            'title' => 'Link Whisper: Run Autolink Rules',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
);
