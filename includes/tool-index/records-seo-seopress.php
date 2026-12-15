<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\SEO\\Seopress_Get_Post_Seo' => array(
        'name' => 'wp_seopress_get_post_seo',
        'category' => 'seopress',
        'annotations' => array(
            'title' => 'SEOPress: Get Post Seo',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Seopress_Update_Title_Desc' => array(
        'name' => 'wp_seopress_update_post_title_desc',
        'category' => 'seopress',
        'annotations' => array(
            'title' => 'SEOPress: Update Post Title Desc',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Seopress_Update_Robots' => array(
        'name' => 'wp_seopress_update_post_robots',
        'category' => 'seopress',
        'annotations' => array(
            'title' => 'SEOPress: Update Post Robots',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Seopress_Update_Social' => array(
        'name' => 'wp_seopress_update_post_social',
        'category' => 'seopress',
        'annotations' => array(
            'title' => 'SEOPress: Update Post Social',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Seopress_Update_Keywords' => array(
        'name' => 'wp_seopress_update_post_keywords',
        'category' => 'seopress',
        'annotations' => array(
            'title' => 'SEOPress: Update Post Keywords',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Seopress_Get_Content_Analysis' => array(
        'name' => 'wp_seopress_get_content_analysis',
        'category' => 'seopress',
        'annotations' => array(
            'title' => 'SEOPress: Get Content Analysis',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Seopress_Get_Term_Seo' => array(
        'name' => 'wp_seopress_get_term_seo',
        'category' => 'seopress',
        'annotations' => array(
            'title' => 'SEOPress: Get Term Seo',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
);
