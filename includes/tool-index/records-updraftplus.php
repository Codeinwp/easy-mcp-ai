<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\UpdraftPlus\\List_Backups' => array(
        'name' => 'wp_updraftplus_list_backups',
        'category' => 'updraftplus',
        'annotations' => array(
            'title' => 'UpdraftPlus: List Backups',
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
    'Easy_MCP_AI\\Tools\\UpdraftPlus\\Get_Backup_Status' => array(
        'name' => 'wp_updraftplus_get_backup_status',
        'category' => 'updraftplus',
        'annotations' => array(
            'title' => 'UpdraftPlus: Get Backup Status',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\UpdraftPlus\\Start_Backup' => array(
        'name' => 'wp_updraftplus_start_backup',
        'category' => 'updraftplus',
        'annotations' => array(
            'title' => 'UpdraftPlus: Start Backup',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'idempotentHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => false,
    ),
);
