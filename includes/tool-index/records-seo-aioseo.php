<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\SEO\\Aioseo_Get_Post_Seo' => array(
        'name' => 'wp_aioseo_get_post_seo',
        'category' => 'aioseo',
        'annotations' => array(
            'title' => 'AIOSEO: Get Post Seo',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Aioseo_Update_Post_Seo' => array(
        'name' => 'wp_aioseo_update_post_seo',
        'category' => 'aioseo',
        'annotations' => array(
            'title' => 'AIOSEO: Update Post Seo',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Aioseo_Get_Breadcrumb' => array(
        'name' => 'wp_aioseo_get_breadcrumb',
        'category' => 'aioseo',
        'annotations' => array(
            'title' => 'AIOSEO: Get Breadcrumb',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Aioseo_Get_Search_Appearance' => array(
        'name' => 'wp_aioseo_get_search_appearance',
        'category' => 'aioseo',
        'annotations' => array(
            'title' => 'AIOSEO: Get Search Appearance',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Aioseo_Update_Search_Appearance' => array(
        'name' => 'wp_aioseo_update_search_appearance',
        'category' => 'aioseo',
        'annotations' => array(
            'title' => 'AIOSEO: Update Search Appearance',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
);
