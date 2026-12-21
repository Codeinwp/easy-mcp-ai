<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Avada_Forms\\List_Forms' => array(
        'name' => 'wp_avada_list_forms',
        'category' => 'avada-forms',
        'annotations' => array(
            'title' => 'Avada Forms: List Forms',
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
    'Easy_MCP_AI\\Tools\\Avada_Forms\\Get_Form' => array(
        'name' => 'wp_avada_get_form',
        'category' => 'avada-forms',
        'annotations' => array(
            'title' => 'Avada Forms: Get Form',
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
    'Easy_MCP_AI\\Tools\\Avada_Forms\\Update_Form_Settings' => array(
        'name' => 'wp_avada_update_form_settings',
        'category' => 'avada-forms',
        'annotations' => array(
            'title' => 'Avada Forms: Update Form Settings',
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
    'Easy_MCP_AI\\Tools\\Avada_Forms\\Update_Field' => array(
        'name' => 'wp_avada_update_field',
        'category' => 'avada-forms',
        'annotations' => array(
            'title' => 'Avada Forms: Update Field',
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
    'Easy_MCP_AI\\Tools\\Avada_Forms\\Add_Field' => array(
        'name' => 'wp_avada_add_field',
        'category' => 'avada-forms',
        'annotations' => array(
            'title' => 'Avada Forms: Add Field',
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
    'Easy_MCP_AI\\Tools\\Avada_Forms\\Move_Field' => array(
        'name' => 'wp_avada_move_field',
        'category' => 'avada-forms',
        'annotations' => array(
            'title' => 'Avada Forms: Move Field',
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
    'Easy_MCP_AI\\Tools\\Avada_Forms\\Delete_Field' => array(
        'name' => 'wp_avada_delete_field',
        'category' => 'avada-forms',
        'annotations' => array(
            'title' => 'Avada Forms: Delete Field',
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
