<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\WP_Activity_Log\\List_Events' => array(
        'name' => 'wp_wsal_list_events',
        'category' => 'wp-activity-log',
        'annotations' => array(
            'title' => 'WP Activity Log: List Events',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\WP_Activity_Log\\Get_Event' => array(
        'name' => 'wp_wsal_get_event',
        'category' => 'wp-activity-log',
        'annotations' => array(
            'title' => 'WP Activity Log: Get Event',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\WP_Activity_Log\\Summarize_Events' => array(
        'name' => 'wp_wsal_summarize_events',
        'category' => 'wp-activity-log',
        'annotations' => array(
            'title' => 'WP Activity Log: Summarize Events',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\WP_Activity_Log\\List_Event_Types' => array(
        'name' => 'wp_wsal_list_event_types',
        'category' => 'wp-activity-log',
        'annotations' => array(
            'title' => 'WP Activity Log: List Event Types',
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
