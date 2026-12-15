<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\CPT\\List_CPT_Items' => array(
        'name' => 'wp_list_cpt_items',
        'category' => 'cpt',
        'annotations' => array(
            'title' => 'List Cpt Items',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
        'unless' => array(
            'translations',
        ),
    ),
    'Easy_MCP_AI\\Tools\\CPT\\Get_CPT_Item' => array(
        'name' => 'wp_get_cpt_item',
        'category' => 'cpt',
        'annotations' => array(
            'title' => 'Get Cpt Item',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\CPT\\Create_CPT_Item' => array(
        'name' => 'wp_create_cpt_item',
        'category' => 'cpt',
        'annotations' => array(
            'title' => 'Create Cpt Item',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\CPT\\Update_CPT_Item' => array(
        'name' => 'wp_update_cpt_item',
        'category' => 'cpt',
        'annotations' => array(
            'title' => 'Update Cpt Item',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\CPT\\Delete_CPT_Item' => array(
        'name' => 'wp_delete_cpt_item',
        'category' => 'cpt',
        'annotations' => array(
            'title' => 'Delete Cpt Item',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
);
