<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\GeneratePress\\List_Elements' => array(
        'name' => 'wp_gp_list_elements',
        'category' => 'generatepress',
        'annotations' => array(
            'title' => 'GP Premium: List Elements',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\GeneratePress\\Get_Element' => array(
        'name' => 'wp_gp_get_element',
        'category' => 'generatepress',
        'annotations' => array(
            'title' => 'GP Premium: Get Element',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\GeneratePress\\Create_Element' => array(
        'name' => 'wp_gp_create_element',
        'category' => 'generatepress',
        'annotations' => array(
            'title' => 'GP Premium: Create Element',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\GeneratePress\\Update_Element' => array(
        'name' => 'wp_gp_update_element',
        'category' => 'generatepress',
        'annotations' => array(
            'title' => 'GP Premium: Update Element',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
);
