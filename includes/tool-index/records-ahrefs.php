<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Ahrefs\\Domain_Rating_Free' => array(
        'name' => 'wp_ahrefs_domain_rating_free',
        'category' => 'ahrefs',
        'annotations' => array(
            'title' => 'Ahrefs domain rating (free)',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
);
