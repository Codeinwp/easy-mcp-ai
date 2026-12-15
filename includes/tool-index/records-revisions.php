<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Revisions\\List_Revisions' => array(
        'name' => 'wp_list_revisions',
        'category' => 'revisions',
        'annotations' => array(
            'title' => 'List Revisions',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Revisions\\Get_Revision' => array(
        'name' => 'wp_get_revision',
        'category' => 'revisions',
        'annotations' => array(
            'title' => 'Get Revision',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Revisions\\Delete_Revision' => array(
        'name' => 'wp_delete_revision',
        'category' => 'revisions',
        'annotations' => array(
            'title' => 'Delete Revision',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'delete_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Revisions\\Restore_Revision' => array(
        'name' => 'wp_restore_revision',
        'category' => 'revisions',
        'annotations' => array(
            'title' => 'Restore Revision',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
);
