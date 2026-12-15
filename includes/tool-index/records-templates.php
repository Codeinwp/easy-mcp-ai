<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Templates\\List_Templates' => array(
        'name' => 'wp_list_templates',
        'category' => 'templates',
        'annotations' => array(
            'title' => 'List Templates',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_theme_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Templates\\Get_Template' => array(
        'name' => 'wp_get_template',
        'category' => 'templates',
        'annotations' => array(
            'title' => 'Get Template',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_theme_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Templates\\Update_Template' => array(
        'name' => 'wp_update_template',
        'category' => 'templates',
        'annotations' => array(
            'title' => 'Update Template',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_theme_options',
        'requires' => array(),
        'static' => false,
    ),
);
