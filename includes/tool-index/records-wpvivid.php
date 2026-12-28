<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Wpvivid\\List_Backups' => array(
        'name' => 'wp_wpvivid_list_backups',
        'category' => 'wpvivid',
        'annotations' => array(
            'title' => 'WPvivid: List Backups',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Wpvivid\\Start_Backup' => array(
        'name' => 'wp_wpvivid_start_backup',
        'category' => 'wpvivid',
        'annotations' => array(
            'title' => 'WPvivid: Start Backup',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Wpvivid\\Get_Backup_Status' => array(
        'name' => 'wp_wpvivid_get_backup_status',
        'category' => 'wpvivid',
        'annotations' => array(
            'title' => 'WPvivid: Get Backup Status',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
);
