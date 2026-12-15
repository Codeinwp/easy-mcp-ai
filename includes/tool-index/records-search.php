<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Search\\Search' => array(
        'name' => 'wp_search',
        'category' => 'search',
        'annotations' => array(
            'title' => 'Search',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Search\\Find_In_Site' => array(
        'name' => 'wp_find_in_site',
        'category' => 'search',
        'annotations' => array(
            'title' => 'Find In Site',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(
            'wp_search',
        ),
        'static' => true,
    ),
);
