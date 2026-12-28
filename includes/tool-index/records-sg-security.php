<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\SG_Security\\Get_Status' => array(
        'name' => 'wp_sgs_get_status',
        'category' => 'sg-security',
        'annotations' => array(
            'title' => 'SiteGround Security: Get Status',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SG_Security\\List_Blocked' => array(
        'name' => 'wp_sgs_list_blocked',
        'category' => 'sg-security',
        'annotations' => array(
            'title' => 'SiteGround Security: List Blocked',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SG_Security\\List_Activity' => array(
        'name' => 'wp_sgs_list_activity',
        'category' => 'sg-security',
        'annotations' => array(
            'title' => 'SiteGround Security: List Activity',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
);
