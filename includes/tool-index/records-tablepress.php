<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Tablepress\\List_Tables' => array(
        'name' => 'wp_tablepress_list_tables',
        'category' => 'tablepress',
        'annotations' => array(
            'title' => 'TablePress: List Tables',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'tablepress_list_tables',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Tablepress\\Get_Table' => array(
        'name' => 'wp_tablepress_get_table',
        'category' => 'tablepress',
        'annotations' => array(
            'title' => 'TablePress: Get Table',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'tablepress_edit_tables',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Tablepress\\Create_Table' => array(
        'name' => 'wp_tablepress_create_table',
        'category' => 'tablepress',
        'annotations' => array(
            'title' => 'TablePress: Create Table',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'tablepress_add_tables',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Tablepress\\Update_Table' => array(
        'name' => 'wp_tablepress_update_table',
        'category' => 'tablepress',
        'annotations' => array(
            'title' => 'TablePress: Update Table',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'tablepress_edit_tables',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Tablepress\\Copy_Table' => array(
        'name' => 'wp_tablepress_copy_table',
        'category' => 'tablepress',
        'annotations' => array(
            'title' => 'TablePress: Copy Table',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'tablepress_copy_tables',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Tablepress\\Delete_Table' => array(
        'name' => 'wp_tablepress_delete_table',
        'category' => 'tablepress',
        'annotations' => array(
            'title' => 'TablePress: Delete Table',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'tablepress_delete_tables',
        'requires' => array(),
        'static' => false,
    ),
);
