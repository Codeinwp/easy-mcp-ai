<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\SEO\\Tsf_Get_Post_Seo' => array(
        'name' => 'wp_tsf_get_post_seo',
        'category' => 'the-seo-framework',
        'annotations' => array(
            'title' => 'The SEO Framework: Get Post Seo',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Tsf_Update_Post_Seo' => array(
        'name' => 'wp_tsf_update_post_seo',
        'category' => 'the-seo-framework',
        'annotations' => array(
            'title' => 'The SEO Framework: Update Post Seo',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
);
