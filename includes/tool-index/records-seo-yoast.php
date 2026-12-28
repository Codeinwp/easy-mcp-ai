<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\SEO\\Yoast_Get_Head' => array(
        'name' => 'wp_yoast_get_head',
        'category' => 'yoast-seo',
        'annotations' => array(
            'title' => 'Yoast: Get Head',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Yoast_Get_Post_Seo' => array(
        'name' => 'wp_yoast_get_post_seo',
        'category' => 'yoast-seo',
        'annotations' => array(
            'title' => 'Yoast: Get Post Seo',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Yoast_Update_Post_Seo' => array(
        'name' => 'wp_yoast_update_post_seo',
        'category' => 'yoast-seo',
        'annotations' => array(
            'title' => 'Yoast: Update Post Seo',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Yoast_Get_Term_Seo' => array(
        'name' => 'wp_yoast_get_term_seo',
        'category' => 'yoast-seo',
        'annotations' => array(
            'title' => 'Yoast: Get Term Seo',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Yoast_Update_Term_Seo' => array(
        'name' => 'wp_yoast_update_term_seo',
        'category' => 'yoast-seo',
        'annotations' => array(
            'title' => 'Yoast: Update Term Seo',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Yoast_Get_Settings' => array(
        'name' => 'wp_yoast_get_settings',
        'category' => 'yoast-seo',
        'annotations' => array(
            'title' => 'Yoast: Get Settings',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'wpseo_manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Yoast_Update_Settings' => array(
        'name' => 'wp_yoast_update_settings',
        'category' => 'yoast-seo',
        'annotations' => array(
            'title' => 'Yoast: Update Settings',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'wpseo_manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Yoast_Get_Llms_Txt' => array(
        'name' => 'wp_yoast_get_llms_txt',
        'category' => 'yoast-seo',
        'annotations' => array(
            'title' => 'Yoast: Get Llms Txt',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'wpseo_manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Yoast_Update_Llms_Txt' => array(
        'name' => 'wp_yoast_update_llms_txt',
        'category' => 'yoast-seo',
        'annotations' => array(
            'title' => 'Yoast: Update Llms Txt',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'wpseo_manage_options',
        'requires' => array(),
        'static' => true,
    ),
);
