<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Wordfence\\Get_Scan_Issues' => array(
        'name' => 'wp_wordfence_get_scan_issues',
        'category' => 'wordfence',
        'annotations' => array(
            'title' => 'Wordfence: Get Scan Issues',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Wordfence\\Get_Live_Traffic' => array(
        'name' => 'wp_wordfence_get_live_traffic',
        'category' => 'wordfence',
        'annotations' => array(
            'title' => 'Wordfence: Get Live Traffic',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
);
