<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\DFS\\Serp_Google_Organic_Live' => array(
        'name' => 'wp_dfs_serp_google_organic_live',
        'category' => 'dfs',
        'annotations' => array(
            'title' => 'Live Google organic SERP scrape',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\DFS\\Keywords_Search_Volume_Live' => array(
        'name' => 'wp_dfs_keywords_search_volume_live',
        'category' => 'dfs',
        'annotations' => array(
            'title' => 'Google Ads keyword search volume',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\DFS\\Backlinks_Referring_Domains_Live' => array(
        'name' => 'wp_dfs_backlinks_referring_domains_live',
        'category' => 'dfs',
        'annotations' => array(
            'title' => 'Backlinks referring domains list',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\DFS\\On_Page_Instant_Pages' => array(
        'name' => 'wp_dfs_on_page_instant_pages',
        'category' => 'dfs',
        'annotations' => array(
            'title' => 'On-page instant audit',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\DFS\\Account_Balance' => array(
        'name' => 'wp_dfs_account_balance',
        'category' => 'dfs',
        'annotations' => array(
            'title' => 'DataforSEO account balance',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\DFS\\Labs_Keywords_For_Site_Live' => array(
        'name' => 'wp_dfs_labs_keywords_for_site_live',
        'category' => 'dfs',
        'annotations' => array(
            'title' => 'Labs keywords for site',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\DFS\\Labs_Ranked_Keywords_Live' => array(
        'name' => 'wp_dfs_labs_ranked_keywords_live',
        'category' => 'dfs',
        'annotations' => array(
            'title' => 'Labs ranked keywords for domain/URL',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\DFS\\Backlinks_Summary_Live' => array(
        'name' => 'wp_dfs_backlinks_summary_live',
        'category' => 'dfs',
        'annotations' => array(
            'title' => 'Backlinks summary for target',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
);
