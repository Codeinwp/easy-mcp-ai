<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Site_Health\\Get_Site_Health' => array(
        'name' => 'wp_get_site_health',
        'category' => 'site_health',
        'annotations' => array(
            'title' => 'Get Site Health',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'view_site_health_checks',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Site_Health\\List_Cron_Events' => array(
        'name' => 'wp_list_cron_events',
        'category' => 'site_health',
        'annotations' => array(
            'title' => 'List Cron Events',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Site_Health\\Run_Cron_Event' => array(
        'name' => 'wp_run_cron_event',
        'category' => 'site_health',
        'annotations' => array(
            'title' => 'Run Cron Event',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Site_Health\\Get_Error_Log' => array(
        'name' => 'wp_get_error_log',
        'category' => 'site_health',
        'annotations' => array(
            'title' => 'Get Error Log',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Site_Health\\Get_Easy_Mcp_Diagnostics' => array(
        'name' => 'wp_get_easy_mcp_diagnostics',
        'category' => 'site_health',
        'annotations' => array(
            'title' => 'Get Easy Mcp Diagnostics',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Site_Health\\Update_Core' => array(
        'name' => 'wp_update_core',
        'category' => 'site_health',
        'annotations' => array(
            'title' => 'Update WordPress Core',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => true,
        ),
        'default_off' => true,
        'capability' => 'update_core',
        'requires' => array(),
        'static' => true,
    ),
);
