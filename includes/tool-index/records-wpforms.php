<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\WPForms\\Delete_Field' => array(
        'name' => 'wp_wpforms_delete_field',
        'category' => 'wpforms',
        'annotations' => array(
            'title' => 'WPForms: Delete Field',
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
    'Easy_MCP_AI\\Tools\\WPForms\\Move_Field' => array(
        'name' => 'wp_wpforms_move_field',
        'category' => 'wpforms',
        'annotations' => array(
            'title' => 'WPForms: Move Field',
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
    'Easy_MCP_AI\\Tools\\WPForms\\Delete_Form' => array(
        'name' => 'wp_wpforms_delete_form',
        'category' => 'wpforms',
        'annotations' => array(
            'title' => 'WPForms: Delete Form',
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
    'Easy_MCP_AI\\Tools\\WPForms\\Restore_Form' => array(
        'name' => 'wp_wpforms_restore_form',
        'category' => 'wpforms',
        'annotations' => array(
            'title' => 'WPForms: Restore Form',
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
    'Easy_MCP_AI\\Tools\\WPForms\\Update_Notification' => array(
        'name' => 'wp_wpforms_update_notification',
        'category' => 'wpforms',
        'annotations' => array(
            'title' => 'WPForms: Update Notification',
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
    'Easy_MCP_AI\\Tools\\WPForms\\Set_Choice_Defaults' => array(
        'name' => 'wp_wpforms_set_choice_defaults',
        'category' => 'wpforms',
        'annotations' => array(
            'title' => 'WPForms: Set Choice Defaults',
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
