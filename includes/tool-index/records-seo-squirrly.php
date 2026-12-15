<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\SEO\\Squirrly\\Get_Site_Settings' => array(
        'name' => 'wp_squirrly_get_site_settings',
        'category' => 'squirrly-seo',
        'annotations' => array(
            'title' => 'Squirrly SEO: Get Site Settings',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Squirrly\\Update_Site_Settings' => array(
        'name' => 'wp_squirrly_update_site_settings',
        'category' => 'squirrly-seo',
        'annotations' => array(
            'title' => 'Squirrly SEO: Update Site Settings',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
);
