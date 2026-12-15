<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\GSC\\List_Sites' => array(
        'name' => 'wp_gsc_list_sites',
        'category' => 'gsc',
        'annotations' => array(
            'title' => 'List Search Console sites',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\GSC\\Get_Site' => array(
        'name' => 'wp_gsc_get_site',
        'category' => 'gsc',
        'annotations' => array(
            'title' => 'Get Search Console site',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\GSC\\Query_Performance' => array(
        'name' => 'wp_gsc_query_performance',
        'category' => 'gsc',
        'annotations' => array(
            'title' => 'Query Search Console performance',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\GSC\\List_Sitemaps' => array(
        'name' => 'wp_gsc_list_sitemaps',
        'category' => 'gsc',
        'annotations' => array(
            'title' => 'List sitemaps',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\GSC\\Get_Sitemap' => array(
        'name' => 'wp_gsc_get_sitemap',
        'category' => 'gsc',
        'annotations' => array(
            'title' => 'Get sitemap',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\GSC\\Inspect_Url' => array(
        'name' => 'wp_gsc_inspect_url',
        'category' => 'gsc',
        'annotations' => array(
            'title' => 'Inspect URL indexing',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\GSC\\Submit_Sitemap' => array(
        'name' => 'wp_gsc_submit_sitemap',
        'category' => 'gsc',
        'annotations' => array(
            'title' => 'Submit Search Console sitemaps',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\GSC\\Delete_Sitemap' => array(
        'name' => 'wp_gsc_delete_sitemap',
        'category' => 'gsc',
        'annotations' => array(
            'title' => 'Delete Search Console sitemaps',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'idempotentHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
);
