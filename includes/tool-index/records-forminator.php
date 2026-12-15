<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Forminator\\List_Forms' => array(
        'name' => 'wp_forminator_list_forms',
        'category' => 'forminator',
        'annotations' => array(
            'title' => 'Forminator: List Forms',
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
    'Easy_MCP_AI\\Tools\\Forminator\\Get_Form' => array(
        'name' => 'wp_forminator_get_form',
        'category' => 'forminator',
        'annotations' => array(
            'title' => 'Forminator: Get Form',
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
    'Easy_MCP_AI\\Tools\\Forminator\\Add_Field' => array(
        'name' => 'wp_forminator_add_field',
        'category' => 'forminator',
        'annotations' => array(
            'title' => 'Forminator: Add Field',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Forminator\\Update_Field' => array(
        'name' => 'wp_forminator_update_field',
        'category' => 'forminator',
        'annotations' => array(
            'title' => 'Forminator: Update Field',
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
    'Easy_MCP_AI\\Tools\\Forminator\\Move_Field' => array(
        'name' => 'wp_forminator_move_field',
        'category' => 'forminator',
        'annotations' => array(
            'title' => 'Forminator: Move Field',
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
    'Easy_MCP_AI\\Tools\\Forminator\\Delete_Field' => array(
        'name' => 'wp_forminator_delete_field',
        'category' => 'forminator',
        'annotations' => array(
            'title' => 'Forminator: Delete Field',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => false,
    ),
);
