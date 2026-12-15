<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Site_Kit\\Get_Status' => array(
        'name' => 'wp_sitekit_get_status',
        'category' => 'sitekit',
        'annotations' => array(
            'title' => 'Site Kit: status',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Site_Kit\\GA_Run_Report' => array(
        'name' => 'wp_sitekit_ga_run_report',
        'category' => 'sitekit',
        'annotations' => array(
            'title' => 'Site Kit: GA4 report',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Site_Kit\\GA_List_Key_Events' => array(
        'name' => 'wp_sitekit_ga_list_key_events',
        'category' => 'sitekit',
        'annotations' => array(
            'title' => 'Site Kit: GA4 key events',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Site_Kit\\GSC_Query_Performance' => array(
        'name' => 'wp_sitekit_gsc_query_performance',
        'category' => 'sitekit',
        'annotations' => array(
            'title' => 'Site Kit: Search Console performance',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => false,
    ),
);
