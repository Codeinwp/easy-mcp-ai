<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\SEO\\Slimseo_Get_Post_Seo' => array(
        'name' => 'wp_slimseo_get_post_seo',
        'category' => 'slim-seo',
        'annotations' => array(
            'title' => 'Slim SEO: Get Post Seo',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Slimseo_Update_Post_Seo' => array(
        'name' => 'wp_slimseo_update_post_seo',
        'category' => 'slim-seo',
        'annotations' => array(
            'title' => 'Slim SEO: Update Post Seo',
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
