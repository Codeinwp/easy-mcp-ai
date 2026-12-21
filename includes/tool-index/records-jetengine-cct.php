<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\JetEngine_Cct\\List_Cct_Items' => array(
        'name' => 'wp_jetengine_list_cct_items',
        'category' => 'jetengine',
        'annotations' => array(
            'title' => 'JetEngine: List Cct Items',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\JetEngine_Cct\\Get_Cct_Item' => array(
        'name' => 'wp_jetengine_get_cct_item',
        'category' => 'jetengine',
        'annotations' => array(
            'title' => 'JetEngine: Get Cct Item',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\JetEngine_Cct\\Create_Cct_Item' => array(
        'name' => 'wp_jetengine_create_cct_item',
        'category' => 'jetengine',
        'annotations' => array(
            'title' => 'JetEngine: Create Cct Item',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\JetEngine_Cct\\Update_Cct_Item' => array(
        'name' => 'wp_jetengine_update_cct_item',
        'category' => 'jetengine',
        'annotations' => array(
            'title' => 'JetEngine: Update Cct Item',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\JetEngine_Cct\\Delete_Cct_Item' => array(
        'name' => 'wp_jetengine_delete_cct_item',
        'category' => 'jetengine',
        'annotations' => array(
            'title' => 'JetEngine: Delete Cct Item',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => false,
    ),
);
