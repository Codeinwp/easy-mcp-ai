<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\SiteGuard\\Get_Status' => array(
        'name' => 'wp_siteguard_get_status',
        'category' => 'siteguard',
        'annotations' => array(
            'title' => 'SiteGuard: Get Status',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SiteGuard\\List_Lockouts' => array(
        'name' => 'wp_siteguard_list_lockouts',
        'category' => 'siteguard',
        'annotations' => array(
            'title' => 'SiteGuard: List Lockouts',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\SiteGuard\\List_Logins' => array(
        'name' => 'wp_siteguard_list_logins',
        'category' => 'siteguard',
        'annotations' => array(
            'title' => 'SiteGuard: List Logins',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
);
