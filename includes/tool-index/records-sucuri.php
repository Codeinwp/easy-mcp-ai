<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Sucuri\\Get_Status' => array(
        'name' => 'wp_sucuri_get_status',
        'category' => 'sucuri',
        'annotations' => array(
            'title' => 'Sucuri: Get Status',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Sucuri\\List_Logins' => array(
        'name' => 'wp_sucuri_list_logins',
        'category' => 'sucuri',
        'annotations' => array(
            'title' => 'Sucuri: List Logins',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Sucuri\\List_Events' => array(
        'name' => 'wp_sucuri_list_events',
        'category' => 'sucuri',
        'annotations' => array(
            'title' => 'Sucuri: List Events',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
);
