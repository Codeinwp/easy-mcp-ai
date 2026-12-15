<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Contact_Form_7\\List_Forms' => array(
        'name' => 'wp_cf7_list_forms',
        'category' => 'contact-form-7',
        'annotations' => array(
            'title' => 'Contact Form 7: List Forms',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Contact_Form_7\\Get_Form' => array(
        'name' => 'wp_cf7_get_form',
        'category' => 'contact-form-7',
        'annotations' => array(
            'title' => 'Contact Form 7: Get Form',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Contact_Form_7\\Create_Form' => array(
        'name' => 'wp_cf7_create_form',
        'category' => 'contact-form-7',
        'annotations' => array(
            'title' => 'Contact Form 7: Create Form',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Contact_Form_7\\Update_Form' => array(
        'name' => 'wp_cf7_update_form',
        'category' => 'contact-form-7',
        'annotations' => array(
            'title' => 'Contact Form 7: Update Form',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Contact_Form_7\\Delete_Form' => array(
        'name' => 'wp_cf7_delete_form',
        'category' => 'contact-form-7',
        'annotations' => array(
            'title' => 'Contact Form 7: Delete Form',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
);
