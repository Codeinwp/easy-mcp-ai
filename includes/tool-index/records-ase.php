<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Ase\\List_Definitions' => array(
        'name' => 'wp_ase_list_definitions',
        'category' => 'ase',
        'annotations' => array(
            'title' => 'ASE: List Definitions',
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
    'Easy_MCP_AI\\Tools\\Ase\\Get_Definition' => array(
        'name' => 'wp_ase_get_definition',
        'category' => 'ase',
        'annotations' => array(
            'title' => 'ASE: Get Definition',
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
    'Easy_MCP_AI\\Tools\\Ase\\Create_Definition' => array(
        'name' => 'wp_ase_create_definition',
        'category' => 'ase',
        'annotations' => array(
            'title' => 'ASE: Create Definition',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Ase\\Update_Definition' => array(
        'name' => 'wp_ase_update_definition',
        'category' => 'ase',
        'annotations' => array(
            'title' => 'ASE: Update Definition',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Ase\\Delete_Definition' => array(
        'name' => 'wp_ase_delete_definition',
        'category' => 'ase',
        'annotations' => array(
            'title' => 'ASE: Delete Definition',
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
    'Easy_MCP_AI\\Tools\\Ase\\Get_Field_Values' => array(
        'name' => 'wp_ase_get_field_values',
        'category' => 'ase',
        'annotations' => array(
            'title' => 'ASE: Get Field Values',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Ase\\Update_Field_Values' => array(
        'name' => 'wp_ase_update_field_values',
        'category' => 'ase',
        'annotations' => array(
            'title' => 'ASE: Update Field Values',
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
);
