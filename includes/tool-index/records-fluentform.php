<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Fluentform\\Get_Form_Fields' => array(
        'name' => 'wp_fluentform_get_form_fields',
        'category' => 'fluentform',
        'annotations' => array(
            'title' => 'Fluent Forms: Get Form Fields',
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
    'Easy_MCP_AI\\Tools\\Fluentform\\Update_Field' => array(
        'name' => 'wp_fluentform_update_field',
        'category' => 'fluentform',
        'annotations' => array(
            'title' => 'Fluent Forms: Update Field',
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
    'Easy_MCP_AI\\Tools\\Fluentform\\Add_Field' => array(
        'name' => 'wp_fluentform_add_field',
        'category' => 'fluentform',
        'annotations' => array(
            'title' => 'Fluent Forms: Add Field',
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
    'Easy_MCP_AI\\Tools\\Fluentform\\Delete_Field' => array(
        'name' => 'wp_fluentform_delete_field',
        'category' => 'fluentform',
        'annotations' => array(
            'title' => 'Fluent Forms: Delete Field',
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
    'Easy_MCP_AI\\Tools\\Fluentform\\Move_Field' => array(
        'name' => 'wp_fluentform_move_field',
        'category' => 'fluentform',
        'annotations' => array(
            'title' => 'Fluent Forms: Move Field',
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
    'Easy_MCP_AI\\Tools\\Fluentform\\Get_Form_Settings' => array(
        'name' => 'wp_fluentform_get_form_settings',
        'category' => 'fluentform',
        'annotations' => array(
            'title' => 'Fluent Forms: Get Form Settings',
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
    'Easy_MCP_AI\\Tools\\Fluentform\\Update_Form_Settings' => array(
        'name' => 'wp_fluentform_update_form_settings',
        'category' => 'fluentform',
        'annotations' => array(
            'title' => 'Fluent Forms: Update Form Settings',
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
);
